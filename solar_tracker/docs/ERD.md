# Entity Relationship Diagram
Image: `ERD.png` (same folder). Text version:

```mermaid
erDiagram
  customers ||--o{ sites : has
  sites ||--o{ installations : hosts
  installations ||--o{ installation_components : contains
  component_models ||--o{ installation_components : "model of"
  installation_components ||--o| warranties : "covered by"
  installations ||--o{ handover_items : "checklist + history"
  installations ||--o{ service_requests : receives
  service_requests ||--o{ service_visits : "visited in"
  service_visits ||--o{ service_parts : uses
  users ||--o{ handover_items : checked_by
  users ||--o{ service_visits : technician
```
Unique keys: users.email, customers.code, installations.installation_no, installation_components.serial_no, service_requests.request_no.
Rules: no cascading deletes (history preserved); one warranty per installed component (enforced in PHP); CHECK constraints on capacity, quantity, charge and warranty dates.
