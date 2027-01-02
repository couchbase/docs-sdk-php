<?php

use \Couchbase\ClusterOptions;
use \Couchbase\Cluster;
use \Couchbase\QueryOptions;
use \Couchbase\QueryScanConsistency;
use \Couchbase\MutationState;

$options = new ClusterOptions();
$options->credentials("Administrator", "password");
$cluster = new Cluster("couchbase://localhost", $options);

$bucket = $cluster->bucket("travel-sample");
$collection = $bucket->scope("inventory")->collection("hotel");

// tag::positionalParams[]
$options = new QueryOptions();
$options->positionalParameters(["France"]);
// NOTE: string is single-quoted to avoid PHP variable substitutions and pass '$1' as is
$result = $cluster->query('SELECT x.* FROM `travel-sample`.inventory.hotel x WHERE x.`country`=$1 LIMIT 10;', $options);
// end::positionalParams[]

// tag::namedParams[]
$options = new QueryOptions();
$options->namedParameters(['country' => "France"]);
$result = $cluster->query('SELECT x.* FROM `travel-sample`.inventory.hotel x WHERE x.`country`=$country LIMIT 10;', $options);
// end::namedParams[]

// tag::results[]
$options = new QueryOptions();
$options->positionalParameters(["France"]);
$result = $cluster->query('SELECT x.* FROM `travel-sample`.inventory.hotel x WHERE x.`country`=$1 LIMIT 10;', $options);

foreach ($result->rows() as $row) {
    printf("Name: %s, Address: %s, Description: %s\n", $row["name"], $row["address"], $row["description"]);
}
// end::results[]

// tag::scan[]
$query = 'SELECT x.* FROM `travel-sample`.inventory.hotel x WHERE x.`country`="France" LIMIT 10';
$opts = new QueryOptions();
$opts->scanConsistency(QueryScanConsistency::REQUEST_PLUS);
$res = $cluster->query($query, $opts);
// end::scan[]
$idx = 1;
foreach ($res->rows() as $row) {
    printf("%d. %s, \"%s\"\n", $idx++, $row['country'], $row['name']);
}
// tag::metrics[]
printf("Execution Time: %d\n", $res->metaData()->metrics()['executionTime']);
// end::metrics[]

// NOTE: This currently fails with Couchbase Internal Server error.
// Server issue tracked here: https://issues.couchbase.com/browse/MB-46876
// Add back in once Couchbase Server 7.0.1 is available, which will fix this issue.
// tag::consistentWith[]
// create/update document (mutation)
//$res = $collection->upsert("id", ["name" => "somehotel", "type" => "hotel"]);
//
//// create mutation state from mutation results
//$state = new MutationState();
//$state->add($res);
//
//// use mutation state with query optionss
//$opts = new QueryOptions();
//$opts->consistentWith($state);
//$res = $cluster->query('SELECT x.* FROM `travel-sample`.inventory.hotel x WHERE x.`country`="United States" AND x.city LIKE "%pool%" LIMIT 10', $opts);
//// end::consistentWith[]
//$idx = 1;
//foreach ($res->rows() as $row) {
//    printf("%d. %s\n", $idx++, $row['name']);
//}
//
//printf("Execution Time: %d\n", $res->metaData()->metrics()['executionTime']);

// tag::timeout[]
$options = new QueryOptions();
$options->timeout(10000);
$result = $cluster->query('SELECT x.* FROM `travel-sample`.inventory.hotel x WHERE x.`country`="France" LIMIT 10;', $options);
// end::timeout[]

// tag::use-replica[]
$options = new QueryOptions();
$options->useReplica(true);
$result = $cluster->query('SELECT x.* FROM `travel-sample`.inventory.hotel x WHERE x.`country`="France" LIMIT 10;', $options);
// end::use-replica[]

// tag::scope-level-query[]
$opts = new QueryOptions();
$opts->namedParameters(['country' => "France"]);

$scope = $bucket->scope("inventory");
$result = $scope->query('SELECT x.* FROM `airline` x WHERE x.`country`=$country LIMIT 10;', $opts);

foreach ($result->rows() as $row) {
    printf("Name: %s, Callsign: %s, Country: %s\n", $row["name"], $row["callsign"], $row["country"]);
}
// end::scope-level-query[]

// tag::CreateVectorIndexRaBitQ[]
$cluster->query(
    'CREATE VECTOR INDEX `color_desc_rabitq`
      ON `vector-sample`.`color`.`rgb`(`embedding_vector_dot` VECTOR)
      WITH { "dimension": 1536, "similarity": "L2", "description": "IVF,RaBitQ" }'
);
// end::CreateVectorIndexRaBitQ[]

// tag::VectorSearchWithQueryHyperscaleIndex[]
$res = $cluster->query(
    "SELECT d.id, d.question, d.wanted_similar_color_from_search, 
      ARRAY_CONCAT(
        d.couchbase_search_query.knn[0].vector[0:4], 
        ['...']
      ) AS vector 
     FROM `vector-sample`.`color`.`rgb-questions` AS d 
     WHERE d.id = '#87CEEB';",
    QueryOptions::build()->metrics(true)
);
foreach ($res->rows() as $row) {
    print("\nFound match:\n");
    print_r($row);
}
// end::VectorSearchWithQueryHyperscaleIndex[]

// tag::VectorSearchWithQueryParameterized[]
$result = $cluster->query(
    "SELECT d.id, d.question, d.wanted_similar_color_from_search, 
        ARRAY_CONCAT(
            d.couchbase_search_query.knn[0].vector[0:4], 
            ['...']
        ) AS vector 
     FROM `vector-sample`.`color`.`rgb-questions` AS d 
     WHERE d.id = \$id;",
    QueryOptions::build()->namedParameters(["id" => "#87CEEB"])
);
foreach ($res->rows() as $row) {
    print("\nFound match:\n");
    print_r($row);
}



// end::VectorSearchWithQueryParameterized[]
