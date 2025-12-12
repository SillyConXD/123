use std::time::Duration;

#[derive(Clone, Debug)]
pub struct Config {
    pub database_url: String,
    pub nasa_url: String,
    pub nasa_key: String,
    pub where_iss_url: String,
    pub redis_url: String,
    pub rate_limit_per_minute: u32,
    pub fetch_every_osdr: u64,
    pub fetch_every_iss: u64,
    pub fetch_every_apod: u64,
    pub fetch_every_neo: u64,
    pub fetch_every_donki: u64,
    pub fetch_every_spacex: u64,
    pub http_timeout_secs: u64,
    pub max_retries: u32,
    pub retry_delay_secs: u64,
}

impl Config {
    pub fn from_env() -> Result<Self, String> {
        Ok(Config {
            database_url: std::env::var("DATABASE_URL")
                .map_err(|_| "DATABASE_URL is required".to_string())?,
            nasa_url: std::env::var("NASA_API_URL").unwrap_or_else(|_| {
                "https://visualization.osdr.nasa.gov/biodata/api/v2/datasets/?format=json"
                    .to_string()
            }),
            nasa_key: std::env::var("NASA_API_KEY").unwrap_or_default(),
            where_iss_url: std::env::var("WHERE_ISS_URL").unwrap_or_else(|_| {
                "https://api.wheretheiss.at/v1/satellites/25544".to_string()
            }),
            redis_url: std::env::var("REDIS_URL")
                .unwrap_or_else(|_| "redis://redis:6379".to_string()),
            rate_limit_per_minute: env_u32("RATE_LIMIT_PER_MINUTE", 60),
            fetch_every_osdr: env_u64("FETCH_EVERY_SECONDS", 600),
            fetch_every_iss: env_u64("ISS_EVERY_SECONDS", 120),
            fetch_every_apod: env_u64("APOD_EVERY_SECONDS", 43200),
            fetch_every_neo: env_u64("NEO_EVERY_SECONDS", 7200),
            fetch_every_donki: env_u64("DONKI_EVERY_SECONDS", 3600),
            fetch_every_spacex: env_u64("SPACEX_EVERY_SECONDS", 3600),
            http_timeout_secs: env_u64("HTTP_TIMEOUT_SECS", 30),
            max_retries: env_u32("MAX_RETRIES", 3),
            retry_delay_secs: env_u64("RETRY_DELAY_SECS", 2),
        })
    }

    pub fn http_timeout(&self) -> Duration {
        Duration::from_secs(self.http_timeout_secs)
    }

    pub fn retry_delay(&self) -> Duration {
        Duration::from_secs(self.retry_delay_secs)
    }
}

fn env_u64(key: &str, default: u64) -> u64 {
    std::env::var(key)
        .ok()
        .and_then(|s| s.parse().ok())
        .unwrap_or(default)
}

fn env_u32(key: &str, default: u32) -> u32 {
    std::env::var(key)
        .ok()
        .and_then(|s| s.parse().ok())
        .unwrap_or(default)
}

