<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../../vendor/autoload.php';

/*
 * Set couchbase.log_level to WARN or a more detailed level in php.ini to see the reports
 */

// tag::orphanLogging[]
use Couchbase\Cluster;
use Couchbase\ClusterOptions;
use Couchbase\Exception\TimeoutException;
use Couchbase\GetOptions;
use Couchbase\ThresholdLoggingOptions;

$tracing = new ThresholdLoggingOptions();
$tracing->orphanedEmitInterval(5_000); // milliseconds
$tracing->orphanedSampleSize(2);

$options = new ClusterOptions();
$options->credentials("Administrator", "password");
$options->thresholdLoggingTracerOptions($tracing);

$cluster = Cluster::connect("couchbase://localhost", $options);
$collection = $cluster->bucket("travel-sample")->scope("inventory")->collection("airport");
// end::orphanLogging[]

// tag::orphanTimeout[]
/*
 * Create a document of about 13 MB, which takes several milliseconds to read
 */
$document = ["noise" => base64_encode(random_bytes(10_000_000))];
$collection->upsert("foo", $document);

/*
 * Read the document with a timeout that is shorter than the read takes
 */
$options = GetOptions::build()->timeout(1); // milliseconds
for ($i = 0; $i < 3; $i++) {
    try {
        $collection->get("foo", $options);
    } catch (TimeoutException $e) {
        echo "Timed out\n";
    }
}

/*
 * Keep the connection open until the SDK logs the report
 */
sleep(6);
// end::orphanTimeout[]

$collection->remove("foo");
