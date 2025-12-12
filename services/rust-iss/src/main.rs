mod config;
mod domain;
mod repo;
mod clients;
mod services;
mod handlers;
mod routes;
mod middleware;
mod validation;

use sqlx::postgres::PgPoolOptions;
use tracing::{error, info};
use tracing_subscriber::{EnvFilter, FmtSubscriber};
use crate::config::Config;
use crate::domain::ApiError;
use crate::repo::{CacheRepository, IssRepository, OsdrRepository};
use crate::clients::{IssApiClient, NasaApiClient, SpaceXApiClient};
use crate::services::{IssDataService, OsdrDataService, SchedulerService};
use crate::middleware::rate_limit_middleware;

#[derive(Clone)]
pub struct ServiceContainer {
    pub iss_data_service: IssDataService,
    pub osdr_data_service: OsdrDataService,
    pub osdr_repository: OsdrRepository,
    pub cache_repository: CacheRepository,
    pub scheduler: SchedulerService,
}

async fn init_db(pool: &sqlx::PgPool) -> anyhow::Result<()> {
    sqlx::query(
        "CREATE TABLE IF NOT EXISTS iss_fetch_log(
            id BIGSERIAL PRIMARY KEY,
            fetched_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            source_url TEXT NOT NULL,
            payload JSONB NOT NULL
        )"
    ).execute(pool).await?;

    sqlx::query(
        "CREATE TABLE IF NOT EXISTS osdr_items(
            id BIGSERIAL PRIMARY KEY,
            dataset_id TEXT,
            title TEXT,
            status TEXT,
            updated_at TIMESTAMPTZ,
            inserted_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            raw JSONB NOT NULL
        )"
    ).execute(pool).await?;
    
    sqlx::query(
        "CREATE UNIQUE INDEX IF NOT EXISTS ux_osdr_dataset_id
         ON osdr_items(dataset_id) WHERE dataset_id IS NOT NULL"
    ).execute(pool).await?;

    sqlx::query(
        "CREATE TABLE IF NOT EXISTS space_cache(
            id BIGSERIAL PRIMARY KEY,
            source TEXT NOT NULL,
            fetched_at TIMESTAMPTZ NOT NULL DEFAULT now(),
            payload JSONB NOT NULL
        )"
    ).execute(pool).await?;
    
    sqlx::query(
        "CREATE INDEX IF NOT EXISTS ix_space_cache_source ON space_cache(source,fetched_at DESC)"
    ).execute(pool).await?;

    Ok(())
}

#[tokio::main]
async fn main() -> anyhow::Result<()> {
    let subscriber = FmtSubscriber::builder()
        .with_env_filter(EnvFilter::from_default_env())
        .finish();
    let _ = tracing::subscriber::set_global_default(subscriber);

    dotenvy::dotenv().ok();

    let config = Config::from_env()?;
    let pool = PgPoolOptions::new()
        .max_connections(5)
        .connect(&config.database_url)
        .await?;
    
    init_db(&pool).await?;

    // Repositories
    let iss_repository = IssRepository::new(pool.clone());
    let osdr_repository = OsdrRepository::new(pool.clone());
    let cache_repository = CacheRepository::new(pool.clone());

    // API Clients
    let iss_api_client = IssApiClient::new(&config)?;
    let nasa_api_client = NasaApiClient::new(&config)?;
    let spacex_api_client = SpaceXApiClient::new(&config)?;

    // Data Services
    let iss_data_service = IssDataService::new(iss_repository.clone(), iss_api_client.clone());
    let osdr_data_service = OsdrDataService::new(osdr_repository.clone(), nasa_api_client.clone());
    let scheduler = SchedulerService::new(
        config.clone(),
        iss_data_service.clone(),
        osdr_data_service.clone(),
        cache_repository.clone(),
        nasa_api_client.clone(),
        spacex_api_client.clone(),
    );

    // Start background schedulers
    scheduler.start();

    let container = ServiceContainer {
        iss_data_service: iss_data_service.clone(),
        osdr_data_service: osdr_data_service.clone(),
        osdr_repository: osdr_repository.clone(),
        cache_repository: cache_repository.clone(),
        scheduler: scheduler.clone(),
    };

    let app = routes::create_router()
        .layer(
            tower::ServiceBuilder::new()
                .layer(rate_limit_middleware(&config))
        )
        .with_state(container);

    let listener = tokio::net::TcpListener::bind(("0.0.0.0", 3000)).await?;
    info!("rust_iss listening on 0.0.0.0:3000");
    axum::serve(listener, app.into_make_service()).await?;
    Ok(())
}
