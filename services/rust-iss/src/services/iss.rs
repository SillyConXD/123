use crate::clients::IssApiClient;
use crate::domain::ApiError;
use crate::repo::IssRepository;

#[derive(Clone)]
pub struct IssDataService {
    pub repository: IssRepository,
    api_client: IssApiClient,
}

impl IssDataService {
    pub fn new(repository: IssRepository, api_client: IssApiClient) -> Self {
        Self { repository, api_client }
    }

    pub async fn fetch_and_store(&self) -> Result<(), ApiError> {
        let json = self.api_client.fetch().await?;
        crate::validation::IssValidator::validate_payload(&json)?;
        self.repository.insert(&self.api_client.url, json).await?;
        Ok(())
    }

    pub async fn get_last(&self) -> Result<Option<crate::domain::IssRecord>, ApiError> {
        self.repository.get_last().await
    }

    pub async fn get_trend(&self) -> Result<crate::domain::Trend, ApiError> {
        self.repository.get_trend().await
    }
}

