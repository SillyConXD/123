use serde_json::Value;
use crate::domain::ApiError;

pub struct OsdrValidator;

impl OsdrValidator {
    pub fn validate_item(item: &Value) -> Result<(), ApiError> {
        if !item.is_object() {
            return Err(ApiError::Validation("OSDR item must be an object".to_string()));
        }
        Ok(())
    }
}

