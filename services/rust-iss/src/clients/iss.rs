use std::time::Duration;
use reqwest::Client;
use serde_json::Value;
use crate::config::Config;
use crate::domain::ApiError;

#[derive(Clone)]
pub struct IssApiClient {
    client: Client,
    pub url: String,
}

impl IssApiClient {
    pub fn new(config: &Config) -> Result<Self, ApiError> {
        let client = Client::builder()
            .timeout(config.http_timeout())
            .user_agent("rust_iss/1.0")
            .build()?;
        Ok(Self {
            client,
            url: config.where_iss_url.clone(),
        })
    }

    pub async fn fetch(&self) -> Result<Value, ApiError> {
        let resp = self.client.get(&self.url).send().await?;
        let json: Value = resp.json().await?;
        Ok(json)
    }
}

