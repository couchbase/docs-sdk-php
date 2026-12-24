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


// #tag::mutateInArrayAppend[]
$result = $collection->MutateIn("hotel_1368", [
    new \Couchbase\MutateArrayAppendSpec("public_likes", ["Mike Rutherford"])
]);
// public_likes is now ["Georgette Rutherford V", ..., "Laila Ernser", "Mike Rutherford"]
// #end::mutateInArrayAppend[]

// #tag::mutateInArrayPrepend[]
$result = $collection->MutateIn("hotel_1368", [
    new \Couchbase\MutateArrayPrependSpec("public_likes", ["John Smith"])
]);
// public_likes is now ["John Smith", "Georgette Rutherford V", ...]
// #end::mutateInArrayPrepend[]

// #tag::mutateInArrayDoc[]
$result = $collection->upsert("my_array", []);
$result = $collection->mutateIn("my_array", [
    new \Couchbase\MutateArrayAppendSpec("", ["some element"])
]);
// the document my_array is now ["some element"]
// #end::mutateInArrayDoc[]

// #tag::mutateInArrayDocMulti[]
$result = $collection->mutateIn("my_array", [
    new \Couchbase\MutateArrayAppendSpec("", ["elem1", "elem2", "elem3"])
]);
// the document my_array is now ["some_element", "elem1", "elem2", "elem3"]
// #end::mutateInArrayDocMulti[]

// #tag::mutateInArrayDocMultiSingle[]
$result = $collection->mutateIn("my_array", [
    new \Couchbase\MutateArrayAppendSpec("", [["elem1", "elem2", "elem3"]])
]);
// the document my_array is now ["some_element", ["elem1", "elem2", "elem3"]]
// #end::mutateInArrayDocMultiSingle[]

// #tag::mutateInArrayAppendMulti[]
$result = $collection->mutateIn("my_array", [
    new \Couchbase\MutateArrayAppendSpec("", ["elem1"]),
    new \Couchbase\MutateArrayAppendSpec("", ["elem2"]),
    new \Couchbase\MutateArrayAppendSpec("", ["elem3"]),
]);
// #end::mutateInArrayAppendMulti[]

// #tag::mutateInArrayAppendCreatePath[]
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateArrayAppendSpec("some.array", ["Hello", "World"], false, true)
    ]);
// #end::mutateInArrayAppendCreatePath[]

// #tag::mutateInArrayAddUnique[]
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateArrayAddUniqueSpec("public_likes", "Terry Smith")
]);
// => Success

$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateArrayAddUniqueSpec("public_likes", "Terry Smith")
]);
// => SubdocPathExists exception!
// #end::mutateInArrayAddUnique[]

// #tag::mutateInArrayInsert[]
$result = $collection->upsert("array", ["Hello", "world"]);
$result = $collection->mutateIn("array", [
    new \Couchbase\MutateArrayInsertSpec("[1]", ["cruel"])
]);
// #end::mutateInArrayInsert[]

// #tag::mutateInArrayReplace[]
$result = $collection->mutateIn("hotel_1368", [
    new \Couchbase\MutateReplaceSpec("public_likes[0]", "Mike Rutherford")
]);
// #end::mutateInArrayReplace[]