use chrono::{DateTime, Utc};
use serde_json::Value;
use sqlx::PgPool;
use crate::domain::{ApiError, SpaceCache};

#[derive(Clone)]
pub struct CacheRepository {
    pool: PgPool,
}

impl CacheRepository {
    pub fn new(pool: PgPool) -> Self {
        Self { pool }
    }

    pub async fn get_latest(&self, source: &str) -> Result<Option<SpaceCache>, ApiError> {
        let row = sqlx::query(
            "SELECT fetched_at, payload FROM space_cache
             WHERE source = $1 ORDER BY id DESC LIMIT 1"
        )
        .bind(source)
        .fetch_optional(&self.pool)
        .await?;

        Ok(row.map(|r| SpaceCache {
            source: source.to_string(),
            fetched_at: r.get("fetched_at"),
            payload: r.get("payload"),
        }))
    }

    pub async fn insert(&self, source: &str, payload: Value) -> Result<(), ApiError> {
        sqlx::query("INSERT INTO space_cache(source, payload) VALUES ($1,$2)")
            .bind(source)
            .bind(payload)
            .execute(&self.pool)
            .await?;
        Ok(())
    }
}

