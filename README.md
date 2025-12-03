Example of service class that implements App\ShippingServiceInterface interface.
Service should send a command to Amazon's fulfillment network (FBA) to fulfill seller order
using seller inventory in Amazon's fulfillment network (FBA) and return the tracking
number as string for this order when method ship will be invoked.
Link to FBA API documentation: https://developer-docs.amazon.com/sp-api

SP-API Sandbox Client (optional)

- A minimal SP‑API FBA Outbound client is included under `src/Service/SpApi`.
- It supports sandbox via `SPAPI_HOST=sandbox.sellingpartnerapi-<region>.amazon.com`.
- It performs LWA token retrieval and AWS SigV4 signing (service `execute-api`).
 - In sandbox, fulfillment order status is advanced through Planning → Processing → Complete before polling for tracking.

Configure via copy run.sh.example to run.sh and fill:

- `SPAPI_HOST` (default `sandbox.sellingpartnerapi-na.amazon.com`)
- `SPAPI_REGION` (default `us-east-1` for NA)
- `SPAPI_MARKETPLACE_ID` (optional, adds `marketplaceId` to requests)
- `AWS_ACCESS_KEY_ID`
- `AWS_SECRET_ACCESS_KEY`
- `AWS_SESSION_TOKEN` (optional, for assumed roles)
- `LWA_CLIENT_ID`
- `LWA_CLIENT_SECRET`
- `LWA_REFRESH_TOKEN` (recommended; else falls back to client_credentials)
- `SPAPI_USER_AGENT` (optional)

Usage example:

```
bash run.sh
```
