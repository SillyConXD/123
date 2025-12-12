use std::time::Duration;
use tokio::time::sleep;
use tracing::{error, info};
use crate::clients::{NasaApiClient, SpaceXApiClient};
use crate::config::Config;
use crate::domain::ApiError;
use crate::repo::{CacheRepository, IssRepository, OsdrRepository};
use crate::services::{IssDataService, OsdrDataService};

#[derive(Clone)]
pub struct SchedulerService {
    config: Config,
    iss_data_service: IssDataService,
    osdr_data_service: OsdrDataService,
    cache_repository: CacheRepository,
    nasa_api_client: NasaApiClient,
    spacex_api_client: SpaceXApiClient,
}

impl SchedulerService {
    pub fn new(
        config: Config,
        iss_data_service: IssDataService,
        osdr_data_service: OsdrDataService,
        cache_repository: CacheRepository,
        nasa_api_client: NasaApiClient,
        spacex_api_client: SpaceXApiClient,
    ) -> Self {
        Self {
            config,
            iss_data_service,
            osdr_data_service,
            cache_repository,
            nasa_api_client,
            spacex_api_client,
        }
    }

    pub fn start(&self) {
        let config = self.config.clone();
        let iss_data_service = self.iss_data_service.clone();
        let osdr_data_service = self.osdr_data_service.clone();
        let cache_repository = self.cache_repository.clone();
        let nasa_api_client = self.nasa_api_client.clone();
        let spacex_api_client = self.spacex_api_client.clone();

        // OSDR
        {
            let osdr = osdr_data_service.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = osdr.sync().await {
                        error!("osdr err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_osdr)).await;
                }
            });
        }

        // ISS
        {
            let iss = iss_data_service.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = iss.fetch_and_store().await {
                        error!("iss err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_iss)).await;
                }
            });
        }

        // APOD
        {
            let cache = cache_repository.clone();
            let nasa = nasa_api_client.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = fetch_apod(&cache, &nasa).await {
                        error!("apod err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_apod)).await;
                }
            });
        }

        // NeoWs
        {
            let cache = cache_repository.clone();
            let nasa = nasa_api_client.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = fetch_neo(&cache, &nasa).await {
                        error!("neo err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_neo)).await;
                }
            });
        }

        // DONKI
        {
            let cache = cache_repository.clone();
            let nasa = nasa_api_client.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    let _ = fetch_donki_flr(&cache, &nasa).await;
                    let _ = fetch_donki_cme(&cache, &nasa).await;
                    sleep(Duration::from_secs(cfg.fetch_every_donki)).await;
                }
            });
        }

        // SpaceX
        {
            let cache = cache_repository.clone();
            let spacex = spacex_api_client.clone();
            let cfg = config.clone();
            tokio::spawn(async move {
                loop {
                    if let Err(e) = fetch_spacex(&cache, &spacex).await {
                        error!("spacex err: {:?}", e);
                    }
                    sleep(Duration::from_secs(cfg.fetch_every_spacex)).await;
                }
            });
        }
    }
}

async fn fetch_apod(
    cache: &CacheRepository,
    nasa: &NasaApiClient,
) -> Result<(), ApiError> {
    let json = nasa.fetch_apod().await?;
    cache.insert("apod", json).await?;
    Ok(())
}

async fn fetch_neo(
    cache: &CacheRepository,
    nasa: &NasaApiClient,
) -> Result<(), ApiError> {
    let json = nasa.fetch_neo_feed().await?;
    cache.insert("neo", json).await?;
    Ok(())
}

async fn fetch_donki_flr(
    cache: &CacheRepository,
    nasa: &NasaApiClient,
) -> Result<(), ApiError> {
    let json = nasa.fetch_donki_flr().await?;
    cache.insert("flr", json).await?;
    Ok(())
}

async fn fetch_donki_cme(
    cache: &CacheRepository,
    nasa: &NasaApiClient,
) -> Result<(), ApiError> {
    let json = nasa.fetch_donki_cme().await?;
    cache.insert("cme", json).await?;
    Ok(())
}

async fn fetch_spacex(
    cache: &CacheRepository,
    spacex: &SpaceXApiClient,
) -> Result<(), ApiError> {
    let json = spacex.fetch_next_launch().await?;
    cache.insert("spacex", json).await?;
    Ok(())
}

