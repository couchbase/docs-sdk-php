<?php
use \Couchbase\ClusterOptions;
use \Couchbase\Cluster;

$opts = new ClusterOptions();
$opts->credentials("Administrator", "password");
$cluster = new Cluster("couchbase://localhost", $opts);
$collection = $cluster->bucket("travel-sample")->scope("tenant_agent_00")->collection("users");

printf("Creating hotel_1368 document\n");
$hotel1368 = json_decode(file_get_contents("hotel_1368.json"));
$collection->upsert("hotel_1368", $hotel1368);
printf("Created hotel_1368 document\n");

// #tag::mutateInConcurrent[]
$operations = [
    new \Couchbase\MutateArrayAppendSpec("public_likes", ["Ann Smith"]),
    new \Couchbase\MutateArrayAppendSpec("reviews", [["author" => "Nedra Cronin", "content" => "Very nice hotel"]])
];
$pids = [];

for ($i = 0; $i < count($operations); $i++) {
    $pid = pcntl_fork();
    if ($pid == -1) {
        die("unable to spawn child process");
    } else if ($pid == 0) {
        // Child process
        concurrent_mutatein($operations[$i]);
        exit(0);
    } else {
        array_push($pids, $pid);
    }
}

foreach ($pids as $child) {
    pcntl_waitpid($child, $status);
}

function concurrent_mutatein($op) {
    $opts = new ClusterOptions();
    $opts->credentials("Administrator", "password");
    $cluster = new Cluster("couchbase://localhost", $opts);
    $collection = $cluster->bucket("travel-sample")->scope("tenant_agent_00")->collection("users");

    $result = $collection->mutateIn("hotel_1368", [
        $op
    ]);
}
// #end::mutateInConcurrent[]
