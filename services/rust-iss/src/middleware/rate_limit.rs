use tower_http::limit::RateLimitLayer;
use crate::config::Config;

pub fn rate_limit_middleware(config: &Config) -> RateLimitLayer {
    RateLimitLayer::new(config.rate_limit_per_minute as u64, std::time::Duration::from_secs(60))
}

