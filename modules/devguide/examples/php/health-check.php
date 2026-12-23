<?php

// tag::imports[]
use Couchbase\Cluster;
use Couchbase\ClusterOptions;
use Couchbase\ServiceType;
// end::imports[]

$options = new ClusterOptions();
$options->credentials("Administrator", "password");
$cluster = new Cluster("couchbase://localhost", $options);

// tag::ping-basic[]
$report = $cluster->ping();
foreach ($report["services"] as $service => $endpoints) {
    foreach ($endpoints as $endpoint) {
        printf("%s %s %s %dus\n", $service, $endpoint["remote"], $endpoint["state"], $endpoint["latencyUs"]);
    }
}
// end::ping-basic[]

// tag::ping-options[]
$report = $cluster->ping([ServiceType::KEY_VALUE, ServiceType::QUERY], "web-1");
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
// end::ping-options[]

// tag::ping-bucket[]
$bucket = $cluster->bucket("travel-sample");
$report = $bucket->ping([ServiceType::KEY_VALUE]);
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
// end::ping-bucket[]

// tag::ping-check[]
function isHealthy(array $report, array $expectedNodes): bool
{
    foreach ($expectedNodes as $service => $count) {
        $endpoints = $report["services"][$service] ?? [];
        if (count($endpoints) < $count) {
            return false;
        }
        foreach ($endpoints as $endpoint) {
            if ($endpoint["state"] !== "ok") {
                return false;
            }
        }
    }
    return true;
}

// The number of nodes that run each service
$expectedNodes = [ServiceType::KEY_VALUE => 1, ServiceType::QUERY => 1];

$bucket = $cluster->bucket("travel-sample");
$report = $bucket->ping(array_keys($expectedNodes));
echo isHealthy($report, $expectedNodes) ? "healthy" : "unhealthy", PHP_EOL;
// end::ping-check[]

// tag::diagnostics-basic[]
$report = $cluster->diagnostics();
foreach ($report["services"] as $service => $endpoints) {
    foreach ($endpoints as $endpoint) {
        printf("%s %s %s\n", $service, $endpoint["remote"], $endpoint["state"]);
    }
}
// end::diagnostics-basic[]

// tag::diagnostics-json[]
$report = $cluster->diagnostics("web-1");
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
// end::diagnostics-json[]
