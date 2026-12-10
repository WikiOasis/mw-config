<?php

$wgMainCacheType = 'redis';
$wgMessageCacheType = 'redis';
$wgCacheDirectory = "/srv/mediawiki/cache/{$wgDBname}";

$wgObjectCaches['parsercache-multiwrite'] = [
	'class' => MultiWriteBagOStuff::class,
	'caches' => [
		0 => $wgObjectCaches['redis'],
		1 => [
			'class' => SqlBagOStuff::class,
			'cluster' => 'pc1',
			'dbDomain' => 'parsercache',
			'purgePeriod' => 0,
			'tableName' => 'objectcache',
			'reportDupes' => false,
		],
	],
];

$wgParserCacheType = 'parsercache-multiwrite';

$wgLanguageConverterCacheType = CACHE_ACCEL;

$wgQueryCacheLimit = 5000;

// 15 days
$wgParserCacheExpireTime = 86400 * 15;

// 10 days
$wgDiscussionToolsTalkPageParserCacheExpiry = 86400 * 10;

// 3 days
$wgRevisionCacheExpiry = 86400 * 3;

// 30 days
$wgObjectCacheSessionExpiry = 86400 * 30;

// 7 days
$wgDLPMaxCacheTime = 604800;

$wgDLPQueryCacheTime = 120;
$wgDplSettings['queryCacheTime'] = 120;

$wgSearchSuggestCacheExpiry = 10800;

if ( !$wmgSharedDomainPathPrefix ) {
	$wgEnableSidebarCache = true;
}

$wgUseLocalMessageCache = true;
$wgInvalidateCacheOnLocalSettingsChange = false;

$wgResourceLoaderUseObjectCacheForDeps = true;

$wgCdnMatchParameterOrder = false;

if ( PHP_SAPI === 'cli' ) {
		// APC not available in CLI mode
		$wgLanguageConverterCacheType = CACHE_NONE;

		// Suppress DEBUG/INFO log noise in CLI scripts; errors and warnings still reach stderr
		$wgMWLoggerDefaultSpi = [
			'class' => \MediaWiki\Logger\MonologSpi::class,
			'args' => [ [
				'loggers' => [
					'@default' => [ 'handlers' => [ 'stderr' ] ],
				],
				'handlers' => [
					'stderr' => [
						'class' => \Monolog\Handler\StreamHandler::class,
						'args'  => [ 'php://stderr', \Monolog\Logger::ERROR ],
					],
				],
			] ],
		];
}

$wgUseGzip = true;

$wgParsoidCacheConfig = [
	'StashType' => null,
	'StashDuration' => 24 * 60 * 60,
];

$wgManageWikiServers = [
	  'task-us-east-011.ovvin.wonet:80',
	  'mw-us-east-011.ovvin.wonet:80',
	  'mw-us-east-012.ovvin.wonet:80',
	  'mw-us-east-021.ovvin.wonet:80',
	  'mw-us-east-022.ovvin.wonet:80',
      'staging-us-east-021.ovvin.wonet:80',
];

$wgJobTypeConf['default'] = [
	'class' => WikiOasis\WikiOasisMagic\JobQueue\JobQueueSentryRedis::class,
	'redisServer' => 'redis-us-east-012.ovvin.wonet:6379',
	'redisConfig' => [],
	'daemonized' => true,
];
