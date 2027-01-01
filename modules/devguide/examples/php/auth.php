<?php

use Couchbase\ClusterOptions;
use Couchbase\Cluster;
use Couchbase\JwtAuthenticator;

// tag::auth1[]
$options = new ClusterOptions();
$options->credentials("Administrator", "password");
$cluster = new Cluster("couchbase://localhost", $options);
$bucket = $cluster->bucket("travel-sample");
// end::auth1[]

// tag::auth2[]
$options = new ClusterOptions();
$options->credentials("Administrator", "password");

# authentication with TLS client certificate
$connectionString = "couchbases://localhost?" .
    "truststorepath=/path/to/ca/certificates.pem&" .
    "certpath=/path/to/client/certificate.pem&" .
    "keypath=/path/to/client/key.pem";

$cluster = new Cluster($connectionString, $options);
$bucket = $cluster->bucket("travel-sample");
// end::auth2[]

// tag::auth3[]
$options = new ClusterOptions();
$options->credentials("Administrator", "password");
$cluster = new Cluster("couchbase://localhost?sasl_mech_force=PLAIN", $options);
$bucket = $cluster->bucket("travel-sample");
// end::auth3[]

function getToken(): string
{
    return "your-jwt";
}

// tag::jwt-connect[]
# Replace getToken() with code that gets a token from your identity provider.
$options = new ClusterOptions();
$options->authenticator(new JwtAuthenticator(getToken()));
$cluster = new Cluster("couchbases://your-ip", $options);
// end::jwt-connect[]

// tag::jwt-refresh[]
$cluster->setAuthenticator(new JwtAuthenticator(getToken()));
// end::jwt-refresh[]
