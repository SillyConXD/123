use serde_json::Value;
use crate::domain::ApiError;

pub struct IssValidator;

impl IssValidator {
    pub fn validate_payload(payload: &Value) -> Result<(), ApiError> {
        if !payload.is_object() {
            return Err(ApiError::Validation("Payload must be an object".to_string()));
        }
        
        if let Some(lat) = payload.get("latitude") {
            if let Some(lat_num) = lat.as_f64() {
                if lat_num < -90.0 || lat_num > 90.0 {
                    return Err(ApiError::Validation(
                        "Latitude must be between -90 and 90".to_string(),
                    ));
                }
            }
        }
        
        if let Some(lon) = payload.get("longitude") {
            if let Some(lon_num) = lon.as_f64() {
                if lon_num < -180.0 || lon_num > 180.0 {
                    return Err(ApiError::Validation(
                        "Longitude must be between -180 and 180".to_string(),
                    ));
                }
            }
        }
        
        Ok(())
    }
}

