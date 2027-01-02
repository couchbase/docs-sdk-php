<?php
/**
 * The following example demonstrates custom transcoders to show have you can
 * encoder specialized kinds of objects, or store data in specialized formats
 * to the server, rather than using the default methods as defined by the SDK.
 *
 * To see a more thorough but complex example of transcoder functions, please
 * see the Couchbase.class.php at the root of the SDK source tree, which
 * contains the default transcoders.
 *
 * NOTE: When using custom transcoders, it is unlikely that the default
 * transcoders will work against the resulting document.  Thus, if you use a
 * custom encoder to store data, you must use the respective decoder for correct
 * behaviour.
 */
use \Couchbase\ClusterOptions;
use \Couchbase\Cluster;
use \Couchbase\UpsertOptions;
use \Couchbase\GetOptions;
use \Couchbase\Transcoder;
use \Couchbase\Exception\DecodingFailureException;

/*
 * Create a new Cluster object to represent the connection to our
 * cluster and specify any needed options such as SSL.
 */
$options = new ClusterOptions();
$options->credentials('Administrator', 'password');
$cluster = new Cluster('couchbase://localhost', $options);

/*
 * We open the default bucket to store our cached data in.
 */
$bucket = $cluster->bucket("travel-sample");
$collection = $bucket->scope("inventory")->collection("airport");

/*
 * Some flags for differentiating what kind of data is stored so our
 * decoder knows what to do with it.
 */
define('CBTE_FLAG_IMG', 1);
define('CBTE_FLAG_JSON', 2);


// tag::transcoder[]
/*
 * Lets define a custom transcoder.  For this example, any image types that
 * are stored will be serialized as a PNG, and all other object types will be
 * encoded as JSON.
 */
class ImageTranscoder implements Transcoder {
    public function encode($value): array {
        if ($value instanceof GdImage) {
            // This is an image, lets capture the PNG data!
            ob_start();
            imagepng($value);
            $png_data = ob_get_clean();

            // Return our bytes and flags
            return [$png_data, CBTE_FLAG_IMG];
        }

        // This is an arbitrary type, lets JSON encode it
        return [json_encode($value), CBTE_FLAG_JSON];
    }

    public function decode(string $bytes, int $flags) {
        if ($flags == CBTE_FLAG_IMG) {
            // Recreate our image object from the stored data
            return imagecreatefromstring($bytes);
        } else if ($flags == CBTE_FLAG_JSON) {
            // Simply JSON decode
            return json_decode($bytes, true);
        }

        throw new DecodingFailureException("Unknown flags: " . $flags);
    }
}
// end::transcoder[]


// tag::usage[]
/*
 * Create an image to test with
 */
$im = imagecreatetruecolor(300, 50);
$text_color = imagecolorallocate($im, 233, 14, 91);
imagestring($im, 6, 10, 10,  'Couchbase Rocks!', $text_color);

/*
 * Store it in Couchbase.  This should execute our custom transcoder.
 */
$options = new UpsertOptions();
$options->transcoder(new ImageTranscoder());
$collection->upsert('test_image', $im, $options);

/*
 * Now lets retreive it back, it should still be an image thanks to our
 * custom transcoder.
 */
$options = new GetOptions();
$options->transcoder(new ImageTranscoder());
$image_doc = $collection->get('test_image', $options);

/*
 * Output our retrieved document to the browser with a image/png content-type.
 */
header('Content-Type: image/png');
imagepng($image_doc->content());
// end::usage[]

// tag::stored-fields[]
class Account implements JsonSerializable {
    public function __construct(
        private string $username,
        private string $email,
        private string $sessionId
    ) {}

    public function jsonSerialize(): mixed {
        return ['username' => $this->username, 'email' => $this->email];
    }
}

$account = new Account('jsmith', 'jsmith@example.com', 'a1b2c3');
$collection->upsert('account-jsmith', $account);

// Stored document: {"username":"jsmith","email":"jsmith@example.com"}
// end::stored-fields[]
