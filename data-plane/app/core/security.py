"""HMAC request signing between Laravel and the data plane.
Must match control-plane/app/Services/DataPlane/DataPlaneClient::sign(). Stdlib only.

    X-VMS-Signature: t=<unix>,v2=hex(hmac_sha256(secret, "<t>.<METHOD>.<target>.<body>"))

<target> is the request path plus "?query" when there is one, exactly as sent. Binding the
method and target means a captured signature can't be replayed against another endpoint
(e.g. a signed empty-body GET reused as DELETE /internal/credentials/{ref}). The older v1
format signed only "<t>.<body>" and is rejected."""
from __future__ import annotations

import hashlib
import hmac
import time


def _mac(secret: str, timestamp: int, method: str, target: str, body: bytes) -> str:
    msg = f"{timestamp}.{method.upper()}.{target}.".encode() + body
    return hmac.new(secret.encode(), msg, hashlib.sha256).hexdigest()


def sign(secret: str, timestamp: int, method: str, target: str, body: bytes) -> str:
    return f"t={timestamp},v2={_mac(secret, timestamp, method, target, body)}"


def verify(secret: str, header: str | None, method: str, target: str, body: bytes, *,
           now: float | None = None, tolerance: int = 300) -> bool:
    if not header or not secret:
        return False
    try:
        parts = dict(p.split("=", 1) for p in header.split(","))
        ts = int(parts["t"])
        given = parts["v2"]
    except (KeyError, ValueError):
        return False
    if abs((now if now is not None else time.time()) - ts) > tolerance:
        return False
    return hmac.compare_digest(_mac(secret, ts, method, target, body), given)
