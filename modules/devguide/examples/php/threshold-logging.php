<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../../vendor/autoload.php';

/*
 * Set couchbase.log_level to WARN or a more detailed level in php.ini to see the reports
 */

// tag::thresholdLogging[]
use Couchbase\Cluster;
use Couchbase\ClusterOptions;
use Couchbase\ThresholdLoggingOptions;

$thresholds = new ThresholdLoggingOptions();
$thresholds->thresholdEmitInterval(3_000); // milliseconds
$thresholds->keyValueThreshold(10); // milliseconds

$options = new ClusterOptions();
$options->credentials("Administrator", "password");
$options->thresholdLoggingTracerOptions($thresholds);

$cluster = Cluster::connect("couchbase://localhost", $options);
$collection = $cluster->bucket("travel-sample")->scope("inventory")->collection("airport");
// end::thresholdLogging[]

// tag::thresholdLongProcessing[]
/*
 * Create a document of about 13 MB, which takes longer than 10 milliseconds to store
 */
$document = ["noise" => base64_encode(random_bytes(10_000_000))];
$collection->upsert("foo", $document);
// end::thresholdLongProcessing[]

$collection->remove("foo");
