use reqwest::Client;
use serde_json::Value;
use crate::config::Config;
use crate::domain::ApiError;

#[derive(Clone)]
pub struct NasaApiClient {
    client: Client,
    api_key: String,
    base_url: String,
}

impl NasaApiClient {
    pub fn new(config: &Config) -> Result<Self, ApiError> {
        let client = Client::builder()
            .timeout(config.http_timeout())
            .user_agent("rust_iss/1.0")
            .build()?;
        Ok(Self {
            client,
            api_key: config.nasa_key.clone(),
            base_url: config.nasa_url.clone(),
        })
    }

    pub async fn fetch_osdr(&self) -> Result<Value, ApiError> {
        let resp = self.client.get(&self.base_url).send().await?;
        if !resp.status().is_success() {
            return Err(ApiError::Http(reqwest::Error::from(
                reqwest::ErrorKind::Request,
            )));
        }
        Ok(resp.json().await?)
    }

    pub async fn fetch_apod(&self) -> Result<Value, ApiError> {
        let url = "https://api.nasa.gov/planetary/apod";
        let mut req = self.client.get(url).query(&[("thumbs", "true")]);
        if !self.api_key.is_empty() {
            req = req.query(&[("api_key", &self.api_key)]);
        }
        Ok(req.send().await?.json().await?)
    }

    pub async fn fetch_neo_feed(&self) -> Result<Value, ApiError> {
        let today = chrono::Utc::now().date_naive();
        let start = today - chrono::Days::new(2);
        let url = "https://api.nasa.gov/neo/rest/v1/feed";
        let mut req = self
            .client
            .get(url)
            .query(&[("start_date", start.to_string()), ("end_date", today.to_string())]);
        if !self.api_key.is_empty() {
            req = req.query(&[("api_key", &self.api_key)]);
        }
        Ok(req.send().await?.json().await?)
    }

    pub async fn fetch_donki_flr(&self) -> Result<Value, ApiError> {
        let (from, to) = last_days(5);
        let url = "https://api.nasa.gov/DONKI/FLR";
        let mut req = self
            .client
            .get(url)
            .query(&[("startDate", from), ("endDate", to)]);
        if !self.api_key.is_empty() {
            req = req.query(&[("api_key", &self.api_key)]);
        }
        Ok(req.send().await?.json().await?)
    }

    pub async fn fetch_donki_cme(&self) -> Result<Value, ApiError> {
        let (from, to) = last_days(5);
        let url = "https://api.nasa.gov/DONKI/CME";
        let mut req = self
            .client
            .get(url)
            .query(&[("startDate", from), ("endDate", to)]);
        if !self.api_key.is_empty() {
            req = req.query(&[("api_key", &self.api_key)]);
        }
        Ok(req.send().await?.json().await?)
    }
}

fn last_days(n: i64) -> (String, String) {
    let to = chrono::Utc::now().date_naive();
    let from = to - chrono::Days::new(n as u64);
    (from.to_string(), to.to_string())
}

