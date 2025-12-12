use reqwest::Client;
use serde_json::Value;
use crate::config::Config;
use crate::domain::ApiError;

#[derive(Clone)]
pub struct SpaceXApiClient {
    client: Client,
}

impl SpaceXApiClient {
    pub fn new(config: &Config) -> Result<Self, ApiError> {
        let client = Client::builder()
            .timeout(config.http_timeout())
            .user_agent("rust_iss/1.0")
            .build()?;
        Ok(Self { client })
    }

    pub async fn fetch_next_launch(&self) -> Result<Value, ApiError> {
        let url = "https://api.spacexdata.com/v4/launches/next";
        Ok(self.client.get(url).send().await?.json().await?)
    }
}

