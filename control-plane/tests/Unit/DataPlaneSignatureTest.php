<?php

namespace Tests\Unit;

use App\Services\DataPlane\DataPlaneClient;
use PHPUnit\Framework\TestCase;

class DataPlaneSignatureTest extends TestCase
{
    /** Same vector as data-plane/tests/test_offline_ring_security_parsers.py */
    public function test_matches_python_vector(): void
    {
        $this->assertSame(
            't=1762761600,v2=5a9599e7f59feca3828c36fa3a64d7095e8c81136e3dbada298fe3f086bafb67',
            DataPlaneClient::sign('s3cret', 1762761600, 'POST', '/internal/nvrs/1/channels/1/live', '{"stream":"sub"}'),
        );
    }

    public function test_signature_depends_on_method_and_path(): void
    {
        $base = DataPlaneClient::sign('s3cret', 1762761600, 'GET', '/internal/nvrs/1/health', '');
        $this->assertNotSame($base, DataPlaneClient::sign('s3cret', 1762761600, 'DELETE', '/internal/nvrs/1/health', ''));
        $this->assertNotSame($base, DataPlaneClient::sign('s3cret', 1762761600, 'GET', '/internal/credentials/abc', ''));
        $this->assertSame($base, DataPlaneClient::sign('s3cret', 1762761600, 'get', '/internal/nvrs/1/health', ''));
    }

    public function test_target_includes_base_url_prefix_and_query(): void
    {
        $this->assertSame('/internal/x', DataPlaneClient::target('http://data-plane:8000', '/internal/x'));
        $this->assertSame('/dp/internal/x?a=1', DataPlaneClient::target('http://gw/dp/', '/internal/x?a=1'));
    }
}
