<?php

require_once 'Couchbase/autoload.php';

use Couchbase\Cluster;
use Couchbase\ClusterOptions;
use Couchbase\ThresholdLoggingOptions;

// tag::cluster-options[]
$options = new ClusterOptions();
$options->credentials("Administrator", "password");
$options->keyValueTimeout(5_000);
$options->queryTimeout(120_000);

$thresholds = new ThresholdLoggingOptions();
$thresholds->keyValueThreshold(100);
$options->thresholdLoggingTracerOptions($thresholds);

$cluster = new Cluster("couchbase://localhost?enable_dns_srv=false", $options);
// end::cluster-options[]

$result = $cluster->query("SELECT 1 AS one");
print_r($result->rows());
