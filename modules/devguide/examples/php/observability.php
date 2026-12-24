<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../../vendor/autoload.php';

// tag::metrics-otel-imports[]
// tag::tracing-otel-imports[]
use Couchbase\Cluster;
use Couchbase\ClusterOptions;
use OpenTelemetry\API\Common\Time\Clock;
use OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory;
use OpenTelemetry\SDK\Common\Attribute\Attributes;
use OpenTelemetry\SDK\Resource\ResourceInfo;
// end::tracing-otel-imports[]
use Couchbase\OpenTelemetry\OpenTelemetryMeter;
use OpenTelemetry\Contrib\Otlp\MetricExporter;
use OpenTelemetry\SDK\Common\Instrumentation\InstrumentationScopeFactory;
use OpenTelemetry\SDK\Metrics\Aggregation\ExplicitBucketHistogramAggregation;
use OpenTelemetry\SDK\Metrics\MeterProvider;
use OpenTelemetry\SDK\Metrics\MetricReader\ExportingReader;
use OpenTelemetry\SDK\Metrics\StalenessHandler\NoopStalenessHandlerFactory;
use OpenTelemetry\SDK\Metrics\View\CriteriaViewRegistry;
use OpenTelemetry\SDK\Metrics\View\SelectionCriteria\InstrumentNameCriteria;
use OpenTelemetry\SDK\Metrics\View\ViewTemplate;
// end::metrics-otel-imports[]
// tag::tracing-otel-imports[]
use Couchbase\GetOptions;
use Couchbase\OpenTelemetry\OpenTelemetryRequestSpan;
use Couchbase\OpenTelemetry\OpenTelemetryRequestTracer;
use OpenTelemetry\Contrib\Otlp\SpanExporter;
use OpenTelemetry\SDK\Trace\Sampler\AlwaysOnSampler;
use OpenTelemetry\SDK\Trace\SpanProcessor\BatchSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
// end::tracing-otel-imports[]
use Couchbase\ThresholdLoggingOptions;

function runOperations($cluster): void
{
    $collection = $cluster->bucket('travel-sample')->scope('inventory')->collection('hotel');
    for ($i = 0; $i < 100; $i++) {
        $collection->get('hotel_10025');
    }
    $cluster->query('SELECT 1 AS one');
}

function tracingLogging(): void
{
    // tag::tracing-configure[]
    $thresholds = new ThresholdLoggingOptions();
    $thresholds->thresholdEmitInterval(60_000); // milliseconds
    $thresholds->keyValueThreshold(2_000); // milliseconds

    $options = new ClusterOptions();
    $options->credentials('Administrator', 'password');
    $options->thresholdLoggingTracerOptions($thresholds);

    $cluster = Cluster::connect('couchbase://localhost', $options);
    // end::tracing-configure[]

    runOperations($cluster);
}

function metricsOpenTelemetry(): void
{
    // tag::metrics-otel-exporter[]
    $transport = (new OtlpHttpTransportFactory())
        ->create('http://localhost:4318/v1/metrics', 'application/x-protobuf');
    $reader = new ExportingReader(new MetricExporter($transport));
    // end::metrics-otel-exporter[]

    // tag::metrics-otel-view[]
    // Boundaries in seconds, from 100 microseconds to 10 seconds.
    $boundaries = [0.0001, 0.00025, 0.0005, 0.001, 0.0025, 0.005, 0.01, 0.1, 1.0, 10.0];

    $views = new CriteriaViewRegistry();
    $views->register(
        new InstrumentNameCriteria('db.client.operation.duration'),
        ViewTemplate::create()->withAggregation(new ExplicitBucketHistogramAggregation($boundaries))
    );
    // end::metrics-otel-view[]

    // tag::metrics-otel-provider[]
    $resource = ResourceInfo::create(Attributes::create(['service.name' => 'inventory-service']));

    $meterProvider = new MeterProvider(
        null,
        $resource,
        Clock::getDefault(),
        Attributes::factory(),
        new InstrumentationScopeFactory(Attributes::factory()),
        [$reader],
        $views,
        null,
        new NoopStalenessHandlerFactory()
    );
    // end::metrics-otel-provider[]

    // tag::metrics-otel-connect[]
    $options = new ClusterOptions();
    $options->credentials('Administrator', 'password');
    $options->meter(new OpenTelemetryMeter($meterProvider));

    $cluster = Cluster::connect('couchbase://localhost', $options);
    // end::metrics-otel-connect[]

    // tag::metrics-otel-operations[]
    $collection = $cluster->bucket('travel-sample')->scope('inventory')->collection('hotel');
    for ($i = 0; $i < 100; $i++) {
        $collection->get('hotel_10025');
    }
    // end::metrics-otel-operations[]

    // tag::metrics-otel-flush[]
    $meterProvider->shutdown();
    // end::metrics-otel-flush[]
}

function tracingOpenTelemetry(): void
{
    // tag::tracing-otel-provider[]
    $transport = (new OtlpHttpTransportFactory())
        ->create('http://localhost:4318/v1/traces', 'application/x-protobuf');

    $tracerProvider = new TracerProvider(
        new BatchSpanProcessor(new SpanExporter($transport), Clock::getDefault()),
        new AlwaysOnSampler(),
        ResourceInfo::create(Attributes::create(['service.name' => 'inventory-service']))
    );
    // end::tracing-otel-provider[]

    // tag::tracing-otel-connect[]
    $options = new ClusterOptions();
    $options->credentials('Administrator', 'password');
    $options->tracer(new OpenTelemetryRequestTracer($tracerProvider));

    $cluster = Cluster::connect('couchbase://localhost', $options);
    // end::tracing-otel-connect[]

    // tag::tracing-otel-parent[]
    $collection = $cluster->bucket('travel-sample')->scope('inventory')->collection('hotel');
    $tracer = $tracerProvider->getTracer('inventory-service');

    $span = $tracer->spanBuilder('read-hotel')->startSpan();
    $parent = new OpenTelemetryRequestSpan($span);

    $collection->get('hotel_10025', GetOptions::build()->parentSpan($parent));

    $span->end();
    // end::tracing-otel-parent[]

    // tag::tracing-otel-flush[]
    $tracerProvider->shutdown();
    // end::tracing-otel-flush[]
}

tracingLogging();
metricsOpenTelemetry();
tracingOpenTelemetry();
