use axum::Router;
use crate::handlers;
use crate::AppState;

pub fn create_router() -> Router<AppState> {
    Router::new()
        .route("/health", axum::routing::get(handlers::health))
        .route("/last", axum::routing::get(handlers::last_iss))
        .route("/fetch", axum::routing::get(handlers::trigger_iss))
        .route("/iss/trend", axum::routing::get(handlers::iss_trend))
        .route("/iss/points", axum::routing::get(handlers::iss_points))
        .route("/osdr/sync", axum::routing::get(handlers::osdr_sync))
        .route("/osdr/list", axum::routing::get(handlers::osdr_list))
        .route("/space/:src/latest", axum::routing::get(handlers::space_latest))
        .route("/space/refresh", axum::routing::get(handlers::space_refresh))
        .route("/space/summary", axum::routing::get(handlers::space_summary))
}

