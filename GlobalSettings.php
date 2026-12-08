<?php
/**
 * GlobalSettings.php
 * Production global settings for WikiOasis
 * This file is included by LocalSettings.php file
 *
 * @var string $IP
 * @var mixed $wgConf
 * @var mixed $wi
 */

use MediaWiki\MediaWikiServices;
use MediaWiki\SpecialPage\DisabledSpecialPage;

// Protect against web entry
if ( !defined( 'MEDIAWIKI' ) ) {
	die( 'Not an entry point.' );
}

// Hooks to power WOFunctions
$wgHooks['CreateWikiGenerateDatabaseLists'][] = 'WikiOasisFunctions::onGenerateDatabaseLists';

$wgHooks['ManageWikiCoreAddFormFields'][] = 'WikiOasisFunctions::onManageWikiCoreAddFormFields';
$wgHooks['ManageWikiCoreFormSubmission'][] = 'WikiOasisFunctions::onManageWikiCoreFormSubmission';

$wgHooks['RequestWikiFormDescriptorModify'][] = 'WikiOasisFunctions::onRequestWikiFormDescriptorModify';
$wgHooks['CreateWikiCreationExtraFields'][] = 'WikiOasisFunctions::onCreateWikiCreationExtraFields';

$wgHooks['CreateWikiCreation'][] = 'WikiOasisFunctions::onCreateWikiCreation';
$wgHooks['wfShellWikiCmd'][] = 'WikiOasisFunctions::onWfShellWikiCmd';

wfLoadExtensions( [
	'CentralAuth',
	'GlobalBlocking',
	'GlobalPreferences',
] );

// ==================
// SUL3 stuff
// ==================

$wgCentralAuthStrict = true;
$wgCentralAuthEnableSul3 = true;

if ( isset( $wgAuthManagerAutoConfig['primaryauth'][LocalPasswordPrimaryAuthenticationProvider::class] ) ) {
	$wgAuthManagerAutoConfig['primaryauth'][LocalPasswordPrimaryAuthenticationProvider::class]['args'][0]['loginOnly'] = true;
}

$wgPasswordConfig['null'] = [ 'class' => InvalidPassword::class ];

$wgLoginNotifyUseCentralId = true;
$wgWebAuthnNewCredsDisabled = true;
$wgCentralAuthSharedDomainCallback = static fn ( $dbname ) =>
"https://{$wi->getSharedDomain()}/$dbname";

// Shared domain asset/CSS handling
if ( $wmgSharedDomainPathPrefix ) {
	$wgLoadScript = "{$wi->server}/w/load.php";
	$wgUseSiteCss = false;
	$wgUseSiteJs = false;
}

if ( $wmgIsCustomDomain && ( $wmgSharedDomainPathPrefix || $wmgIsCustomDomainLoad ) ) {
	$wgLoadScript = 'https://' . $wi->getSharedDomain() . "/$wgDBname/load.php";
}

$wgScriptPath = $wmgSharedDomainPathPrefix ?: '/w';
$wgScript = "$wgScriptPath/index.php";

$wgResourceBasePath = ( $wmgSharedDomainPathPrefix ?: '' ) . '/versions/' . $wi->version;
if ( $wmgIsCustomDomainLoad ) {
	$wgResourceBasePath = $wi->server . $wgResourceBasePath;
}
$wgExtensionAssetsPath = "$wgResourceBasePath/extensions";
$wgStylePath = "$wgResourceBasePath/skins";
$wgLocalStylePath = $wgStylePath;

if ( $wmgSharedDomainPathPrefix ) {
	$wgCentralAuthCookieDomain = '.' . WikiOasisFunctions::getDefaultServer();
	$wgCookiePrefix = 'auth';
	$wgSessionName = 'authSession';
	$wgWebAuthnNewCredsDisabled = false;
	$wgOATHPasswordlessLogin = true;
	$wgWebAuthnRelyingPartyName = 'WikiOasis';

	$wgCheckUserClientHintsEnabled = true;
	$wgCheckUserAlwaysSetClientHintHeaders = true;
}

// ==================
// Extension stuff
// ==================

if ( WikiOasisFunctions::getMediaWikiVersion() === '1.47' ) {
	wfLoadExtension( 'TestKitchen' );
}

if ( $wi->isExtensionActive( 'chameleon' ) ) {
	wfLoadExtension( 'Bootstrap' );
}

if ( !$wmgSharedDomainPathPrefix && $wi->isExtensionActive( 'CirrusSearch' ) ) {
	wfLoadExtension( 'Elastica' );
	$wgSearchType = 'CirrusSearch';
	$wgCirrusSearchServers = [ 'opensearch-us-east-011.ovvin.wonet', 'opensearch-us-east-012.ovvin.wonet' ];

	if ( $wi->isExtensionActive( 'RelatedArticles' ) ) {
		$wgRelatedArticlesUseCirrusSearch = true;
	}
}

if ( $wi->isExtensionActive( 'SocialProfile' ) ) {
	require_once "$IP/extensions/SocialProfile/SocialProfile.php";

	$wgSocialProfileFileBackend = 'AmazonS3';
}

if ( $wi->isExtensionActive( 'UserProfileV2' ) ) {
	$wgUserProfileV2Backend = 'AmazonS3';
	$wgUserProfileGlobalUploadBaseUrl = "https://cdn.wikioasis.org/{$wgDBname}";
}

// JsonConfig
if ( $wi->isExtensionActive( 'JsonConfig' ) ) {
	$wgTrackGlobalJsonLinks = false;

	$wgJsonConfigs = [
		'Map.JsonConfig' => [
			'namespace' => 486,
			'nsName' => 'Data',
			// page name must end in ".map", and contain at least one symbol
			'pattern' => '/.\.map$/',
			'license' => 'CC-BY-SA 4.0',
			'isLocal' => false,
		],
		'Tabular.JsonConfig' => [
			'namespace' => 486,
			'nsName' => 'Data',
			// page name must end in ".tab", and contain at least one symbol
			'pattern' => '/.\.tab$/',
			'license' => 'CC-BY-SA 4.0',
			'isLocal' => false,
		],
	];

	$wgJsonConfigs['Map.JsonConfig']['remote'] = [
		'url' => 'https://commons.miraheze.org/w/api.php'
	];

	$wgJsonConfigs['Tabular.JsonConfig']['remote'] = [
		'url' => 'https://commons.miraheze.org/w/api.php'
	];
}

if ( $wi->isAnyOfExtensionsActive( 'WikibaseClient', 'WikibaseRepository' ) ) {
	// Includes Wikibase Configuration. There is a global and per-wiki system here.
	require_once "/srv/mediawiki/config/features/Wikibase.php";
}

if ( $wi->isAnyOfExtensionsActive( 'StandardDialogs', 'EnhancedUpload' ) ) {
	wfLoadExtension( 'OOJSPlus' );
}

if ( $wi->isExtensionActive( 'PortableInfobox' ) ) {
	// incompatible with Parsoid, tracking in T89
	$wgParserMigrationEnableParsoidDiscussionTools = false;
	$wgParserMigrationEnableParsoidArticlePages = false;
}

// ParserMigration 1.46+ renamed EnableParsoidDiscussionTools to EnableParsoidTalkPages and
// added separate mobile switches (both defaulting to true), so the ManageWiki toggles were
// no longer read. Keep the existing ManageWiki keys and map them onto the new names.
$wgParserMigrationEnableParsoidTalkPages = $wgParserMigrationEnableParsoidDiscussionTools ?? false;
$wgParserMigrationEnableParsoidMobileTalkPages = $wgParserMigrationEnableParsoidTalkPages;
$wgParserMigrationEnableParsoidMobileArticlePages = $wgParserMigrationEnableParsoidArticlePages ?? false;

// MediaWiki 1.47 makes Parsoid the default parser for everything (including links updates and
// jobs). Keep the legacy parser as the default so ParserMigration stays the per-wiki switch,
// and keep legacy and Parsoid output in separate parser caches as 1.46 did, so upgrading
// doesn't effectively invalidate the cache. Both are ignored on 1.46.
$wgUseParsoidParser = false;
$wgSplitParsoidParserCache = true;

if ( $wi->isExtensionActive( 'RatePage' ) ) {
	$wgRPUseMMVModule = false;
}

$articlePath = str_replace( '$1', '', $wgArticlePath );

$wgDiscordNotificationWikiUrl = $wi->server . $articlePath;
$wgDiscordNotificationWikiUrlEnding = '';
$wgDiscordNotificationWikiUrlEndingDeleteArticle = '?action=delete';
$wgDiscordNotificationWikiUrlEndingDiff = '?diff=prev&oldid=';
$wgDiscordNotificationWikiUrlEndingEditArticle = '?action=edit';
$wgDiscordNotificationWikiUrlEndingHistory = '?action=history';
$wgDiscordNotificationWikiUrlEndingUserRights = 'Special:UserRights?user=';

// Public Wikis
if ( !$cwPrivate ) {
	$wgDiscordIncomingWebhookUrl = $wmgGlobalDiscordWebhookUrl;
}

if ( $cwClosed ) {
	$wgRevokePermissions = [
		'*' => [
			'block' => true,
			'createaccount' => true,
			'delete' => true,
			'edit' => true,
			'protect' => true,
			'import' => true,
			'upload' => true,
			'undelete' => true,
		],
	];

	if ( $wi->isExtensionActive( 'Comments' ) ) {
		$wgRevokePermissions['*']['comment'] = true;
	}
}

$wgDataDumpFileBackend = 'AmazonS3';

$wgDataDump = [
	'xml' => [
		'file_ending' => '.xml.gz',
		'useBackendTempStore' => true,
		// An R2 PutObject caps out at 5 GiB, so split large dumps
		'chunkSize' => 480 * 1024 * 1024,
		'startChunkSize' => 1 * 1024 * 1024 * 1024,
		'generate' => [
			'type' => 'mwscript',
			'script' => "$IP/maintenance/dumpBackup.php",
			'options' => [
				'--full',
				'--logs',
				'--uploads',
				'--output',
				"gzip:{$wgTmpDirectory}/" . '${filename}',
			],
			'arguments' => [
				'--namespaces'
			],
		],
		'limit' => 1,
		'permissions' => [
			'view' => 'view-dump',
			'generate' => 'generate-dump',
			'delete' => 'delete-dump',
		],
		'htmlform' => [
			'name' => 'namespaceselect',
			'type' => 'namespaceselect',
			'exists' => true,
			'noArgsValue' => 'all',
			'hide-if' => [ '!==', 'generatedumptype', 'xml' ],
			'label-message' => 'datadump-namespaceselect-label'
		],
	],
	'managewiki_backup' => [
		'file_ending' => '.json',
		'generate' => [
			'type' => 'mwscript',
			'script' => "$IP/extensions/MirahezeMagic/maintenance/generateManageWikiBackup.php",
			'options' => [
				'--filename',
				'${filename}'
			],
		],
		'limit' => 1,
		'permissions' => [
			'view' => 'view-dump',
			'generate' => 'generate-dump',
			'delete' => 'delete-dump',
		],
	],
];

// $wgLogos
$wgLogos = [
	'1x' => $wgLogo,
];

$wgApexLogo = [
	'1x' => $wgLogos['1x'],
	'2x' => $wgLogos['1x'],
];

if ( $wgIcon ) {
	$wgLogos['icon'] = $wgIcon;
}

if ( $wgWordmark ) {
	$wgLogos['wordmark'] = [
		'src' => $wgWordmark,
		'width' => $wgWordmarkWidth,
		'height' => $wgWordmarkHeight,
	];
}

$wgRightsIcon = "https://meta.wikioasis.org$wgResourceBasePath/resources/assets/licenses/cc-by-sa.png";
$wgRightsText = 'Creative Commons Attribution Share Alike';
$wgRightsUrl = 'https://creativecommons.org/licenses/by-sa/4.0/';

/**
 * Override values from ManageWiki.
 * If set in LocalSettings.php, this will be overridden
 * by wiki values there, due to caching forcing SiteConfiguration
 * values to be absolute overrides. This is however how licensing should
 * be forced. LocalSettings.php values should take priority, which they do.
 */
switch ( $wmgWikiLicense ) {
	case 'arr':
		$wgRightsIcon = 'https://static.miraheze.org/commonswiki/6/67/License_icon-copyright-88x31.svg';
		$wgRightsText = 'All Rights Reserved';
		$wgRightsUrl = false;
		break;
	case 'cc-by':
		$wgRightsIcon = "https://meta.wikioasis.org$wgResourceBasePath/resources/assets/licenses/cc-by.png";
		$wgRightsText = 'Creative Commons Attribution 4.0 International (CC BY 4.0)';
		$wgRightsUrl = 'https://creativecommons.org/licenses/by/4.0';
		break;
	case 'cc-by-nc':
		$wgRightsIcon = 'https://mirrors.creativecommons.org/presskit/buttons/88x31/png/by-nc.png';
		$wgRightsText = 'Creative Commons Attribution-NonCommercial 4.0 International (CC BY-NC 4.0)';
		$wgRightsUrl = 'https://creativecommons.org/licenses/by-nc/4.0/';
		break;
	case 'cc-by-nd':
		$wgRightsIcon = 'https://mirrors.creativecommons.org/presskit/buttons/88x31/png/by-nd.png';
		$wgRightsText = 'Creative Commons Attribution-NoDerivatives 4.0 International (CC BY-ND 4.0)';
		$wgRightsUrl = 'https://creativecommons.org/licenses/by-nd/4.0/';
		break;
	case 'cc-by-sa':
		$wgRightsIcon = "https://meta.wikioasis.org$wgResourceBasePath/resources/assets/licenses/cc-by-sa.png";
		$wgRightsText = 'Creative Commons Attribution-ShareAlike 4.0 International (CC BY-SA 4.0)';
		// @phan-suppress-next-line PhanPluginRedundantAssignmentInGlobalScope Kept explicit so each license case is self-contained
		$wgRightsUrl = 'https://creativecommons.org/licenses/by-sa/4.0/';
		break;
	case 'cc-by-sa-2-0-kr':
		$wgRightsIcon = "https://meta.wikioasis.org$wgResourceBasePath/resources/assets/licenses/cc-by-sa.png";
		$wgRightsText = 'Creative Commons BY-SA 2.0 Korea';
		$wgRightsUrl = 'https://creativecommons.org/licenses/by-sa/2.0/kr';
		break;
	case 'cc-by-sa-nc':
		$wgRightsIcon = "https://meta.wikioasis.org$wgResourceBasePath/resources/assets/licenses/cc-by-nc-sa.png";
		$wgRightsText = 'Creative Commons Attribution-NonCommercial-ShareAlike 4.0 International (CC BY-NC-SA 4.0)';
		$wgRightsUrl = 'https://creativecommons.org/licenses/by-nc-sa/4.0/';
		break;
	case 'cc-by-nc-nd':
		$wgRightsIcon = 'https://mirrors.creativecommons.org/presskit/buttons/88x31/png/by-nc-nd.png';
		$wgRightsText = 'Creative Commons Attribution-NonCommercial-NoDerivatives 4.0 International (CC BY-NC-ND 4.0)';
		$wgRightsUrl = 'https://creativecommons.org/licenses/by-nc-nd/4.0/';
		break;
	case 'cc-pd':
		$wgRightsIcon = "https://meta.wikioasis.org$wgResourceBasePath/resources/assets/licenses/cc-0.png";
		$wgRightsText = 'CC0 Public Domain';
		$wgRightsUrl = 'https://creativecommons.org/publicdomain/zero/1.0/';
		break;
	case 'gpl-v3':
		$wgRightsIcon = 'https://www.gnu.org/graphics/gplv3-or-later.png';
		$wgRightsText = 'GPLv3';
		$wgRightsUrl = 'https://www.gnu.org/licenses/gpl-3.0-standalone.html';
		break;
	case 'gfdl':
		$wgRightsIcon = 'https://www.gnu.org/graphics/gfdl-logo-tiny.png';
		$wgRightsText = 'GNU Free Document License 1.3';
		$wgRightsUrl = 'https://www.gnu.org/licenses/fdl-1.3.en.html';
		break;
	case 'empty':
		break;
}

/**
 * Make sure it works to override the footer icon
 * for other overrides in LocalSettings.php.
 */
if ( $wgConf->get( 'wgRightsIcon', $wi->dbname ) ) {
	$wgFooterIcons['copyright']['copyright'] = [
		'url' => $wgConf->get( 'wgRightsUrl', $wi->dbname ),
		'src' => $wgConf->get( 'wgRightsIcon', $wi->dbname ),
		'alt' => $wgConf->get( 'wgRightsText', $wi->dbname ),
	];
}

/*
 * Disable GlobalContributions as it's not performant,
 * has security implications and more generally is a
 * pita to keep running
 */
$wgExtensionFunctions[] = static function () {
	MediaWikiServices::getInstance()->getHookContainer()->register(
		'SpecialPage_initList',
		static function ( &$list ) {
			$list['GlobalContributions'] = DisabledSpecialPage::getCallback( 'GlobalContributions' );
		}
	);
};
