---
paths:
  - 'app/Policies/**'
---

# Policies

## No roles: authentication is the gate, and a policy defines only what it decides

Every request that reaches the app is a parent, authenticated by Authentik forward-auth (ADR 0002). Every parent may do everything, so there are no roles, no staff, no permission matrix, and no policy that tells one parent from another. A rule about a record's state, such as an un-tap refused after the Task's Rollover or a Cash-out the balance can't cover, belongs to the domain class or model that owns it, not to a policy.

If a policy is ever added, it defines only the abilities something asks about. An ability a policy does not define is denied, so a policy never carries `return false` stubs or empty `restore` / `forceDelete` methods.
