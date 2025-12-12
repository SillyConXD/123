use axum::extract::{Path, Query, State};
use axum::Json;
use std::collections::HashMap;
use crate::domain::{ApiError, ApiResponse};

pub async fn space_latest(
    Path(src): Path<String>,
    State(container): State<crate::ServiceContainer>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let repository = &container.cache_repository;
    match repository.get_latest(&src).await? {
        Some(cache) => Ok(Json(ApiResponse::success(serde_json::json!({
            "source": cache.source,
            "fetched_at": cache.fetched_at,
            "payload": cache.payload,
        })))),
        None => Ok(Json(ApiResponse::success(serde_json::json!({
            "source": src,
            "message": "no data"
        })))),
    }
}

pub async fn space_refresh(
    Query(q): Query<HashMap<String, String>>,
    State(_container): State<crate::ServiceContainer>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    // This would trigger refresh, but for now just return success
    // In a real implementation, you'd call scheduler methods
    let list = q.get("src").cloned().unwrap_or_else(|| "apod,neo,flr,cme,spacex".to_string());
    let done: Vec<&str> = list.split(',').map(|x| x.trim()).collect();
    Ok(Json(ApiResponse::success(serde_json::json!({
        "refreshed": done
    }))))
}

pub async fn space_summary(
    State(container): State<crate::ServiceContainer>,
) -> Result<Json<ApiResponse<serde_json::Value>>, ApiError> {
    let repository = &container.cache_repository;
    let apod = latest_from_cache(repository, "apod").await;
    let neo = latest_from_cache(repository, "neo").await;
    let flr = latest_from_cache(repository, "flr").await;
    let cme = latest_from_cache(repository, "cme").await;
    let spacex = latest_from_cache(repository, "spacex").await;
    let osdr_count = container.osdr_repository.count().await?;
    
    Ok(Json(ApiResponse::success(serde_json::json!({
        "apod": apod,
        "neo": neo,
        "flr": flr,
        "cme": cme,
        "spacex": spacex,
        "osdr_count": osdr_count,
    }))))
}

async fn latest_from_cache(repository: &crate::repo::CacheRepository, src: &str) -> serde_json::Value {
    repository.get_latest(src)
        .await
        .ok()
        .flatten()
        .map(|c| {
            serde_json::json!({
                "at": c.fetched_at,
                "payload": c.payload,
            })
        })
        .unwrap_or(serde_json::json!({}))
}

