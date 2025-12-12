use axum::Json;
use chrono::Utc;
use crate::domain::{ApiError, Health, ApiResponse};

pub async fn health() -> Result<Json<ApiResponse<Health>>, ApiError> {
    Ok(Json(ApiResponse::success(Health {
        status: "ok",
        now: Utc::now(),
    })))
}

