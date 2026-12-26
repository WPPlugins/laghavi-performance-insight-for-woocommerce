<?php
/**
 * People vs bots: AI crawlers, AI assistants, search engines, SEO tools and scrapers that read the site.
 *
 * Counted on the server when a bot asks for a page (bots don't run the counter script). Only the bot's name and
 * the page are kept — per day, no IP address. Pages served from a full-page cache may not be counted.
 *
 * @package PerformanceInsight
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bot report.
 */
class LGPI_Bots {

	/** User-agent pattern => name of AI crawlers (training, search and live "browse" fetches). */
	const AI = array(
		'GPTBot'              => 'OpenAI GPTBot (ChatGPT training)',
		'OAI-SearchBot'       => 'OpenAI SearchBot (ChatGPT search)',
		'ChatGPT-User'        => 'ChatGPT (live browsing)',
		'ClaudeBot'           => 'Anthropic ClaudeBot',
		'Claude-User'         => 'Claude (live browsing)',
		'Claude-SearchBot'    => 'Claude SearchBot',
		'anthropic-ai'        => 'Anthropic',
		'PerplexityBot'       => 'PerplexityBot',
		'Perplexity-User'     => 'Perplexity (live browsing)',
		'Google-CloudVertexBot' => 'Google Vertex AI',
		'Gemini-Deep-Research' => 'Google Gemini Deep Research',
		'Meta-ExternalAgent'  => 'Meta AI',
		'meta-externalfetcher' => 'Meta AI (live fetch)',
		'Bytespider'          => 'ByteDance (Doubao)',
		'Amazonbot'           => 'Amazon (Alexa / Rufus)',
		'CCBot'               => 'Common Crawl',
		'cohere-ai'           => 'Cohere',
		'DuckAssistBot'       => 'DuckDuckGo DuckAssist',
		'MistralAI-User'      => 'Mistral Le Chat',
		'YouBot'              => 'You.com',
		'Diffbot'             => 'Diffbot',
		'AI2Bot'              => 'Allen Institute AI2',
		'DeepSeekBot'         => 'DeepSeek',
	);

	/** User-agent pattern => name of search engine crawlers. */
	const SEARCH = array(
		'Googlebot'       => 'Google',
		'bingbot'         => 'Bing',
		'YandexBot'       => 'Yandex',
		'Baiduspider'     => 'Baidu',
		'DuckDuckBot'     => 'DuckDuckGo',
		'Applebot'        => 'Apple (Siri / Spotlight)',
		'Slurp'           => 'Yahoo',
		'PetalBot'        => 'Petal (Huawei)',
		'SeznamBot'       => 'Seznam',
		'Naver'           => 'Naver',
	);

	/**
	 * Visitor types (same rules as the Laghavi hub): [type, user-agent pattern]. First match wins.
	 */
	const RULES = array(
		array( 'ai_assistant', '/ChatGPT-User|Claude-User|Perplexity-User|MistralAI-User|DuckAssistBot|Gemini-Deep-Research|meta-externalfetcher|Google-NotebookLM|NovaAct|Manus-User/i' ),
		array( 'ai_crawler', '/GPTBot|OAI-SearchBot|ClaudeBot|Claude-SearchBot|anthropic-ai|Claude-Web|PerplexityBot|CCBot|Bytespider|TikTokSpider|Amazonbot|Applebot-Extended|meta-externalagent|FacebookBot|Google-Extended|Google-CloudVertexBot|GoogleOther|Diffbot|cohere-ai|cohere-training-data-crawler|AI2Bot|Ai2Bot-Dolma|YouBot|Timpibot|ImagesiftBot|Omgilibot|omgili|PanguBot|Kangaroo Bot|Brightbot|Webzio|ICC-Crawler|img2dataset|Scrapy|FirecrawlAgent|Crawl4AI|GrokBot|DeepSeekBot|Qwen|iaskspider|ChatGLM-Spider|Andibot|bigsur\.ai|LinerBot|Cotoyogi|Factset_spyderbot|wpbot|SBIntuitionsBot|QualifiedBot|Panscient|Novellum|TerraCotta|AwarioBot|Sidetrade/i' ),
		array( 'seo_tool', '/AhrefsBot|AhrefsSiteAudit|SemrushBot|SiteAuditBot|SplitSignalBot|MJ12bot|DotBot|rogerbot|Screaming Frog|Sitebulb|SEOkicks|BLEXBot|serpstatbot|DataForSeoBot|Barkrowler|Seekport|linkdexbot|SeznamBot\/.*SEO|SEOlyticsCrawler|Lumar|DeepCrawl|OnCrawl|ContentKing|JetOctopus|Siteimprove|SERankingBacklinksBot|seranking|Moz\b|SurferBot|Ubersuggest|Neevabot|spbot|SEMrush|Majestic/i' ),
		array( 'search', '/Googlebot|Google-InspectionTool|Storebot-Google|AdsBot-Google|Mediapartners-Google|bingbot|BingPreview|msnbot|YandexBot|YandexImages|Baiduspider|DuckDuckBot|Applebot|Yahoo! Slurp|SeznamBot|Yeti\/|NaverBot|Sogou|Exabot|Qwantify|Qwantbot|MojeekBot|PetalBot|coccocbot/i' ),
		array( 'preview', '/facebookexternalhit|facebookcatalog|Twitterbot|LinkedInBot|Slackbot|Slack-ImgProxy|^WhatsApp|TelegramBot|Discordbot|Pinterestbot|redditbot|SkypeUriPreview|vkShare|Embedly|Iframely|Snap URL Preview|Google-Read-Aloud/i' ),
		array( 'monitor', '/Pingdom|UptimeRobot|StatusCake|Site24x7|Uptime-Kuma|BetterUptime|Better Stack|Freshping|HetrixTools|Chrome-Lighthouse|Lighthouse|PageSpeed|GTmetrix|WebPageTest|Datadog|NewRelic|Checkly|Catchpoint|monitor/i' ),
		array( 'other_bot', '/bot\b|bot\/|crawl|spider|scrape|slurp|archiver|ia_archiver|HeadlessChrome|PhantomJS|puppeteer|playwright|selenium|webdriver|python-requests|python-urllib|aiohttp|httpx|curl\/|Wget|Go-http-client|okhttp|Java\/|Apache-HttpClient|node-fetch|axios\/|undici|libwww|lwp-|HTTrack|Nutch|Heritrix|feedfetcher|Feedly|NetNewsWire|Ruby|PostmanRuntime|insomnia|httpie/i' ),
	);

	/** Visitor type => label. */
	const TYPES = array(
		'human'        => 'People',
		'search'       => 'Search engines',
		'ai_crawler'   => 'AI crawlers (training / AI search)',
		'ai_assistant' => 'AI assistants (live answers)',
		'seo_tool'     => 'SEO & marketing tools',
		'preview'      => 'Link previews',
		'monitor'      => 'Uptime & speed tools',
		'other_bot'    => 'Other bots & scrapers',
	);

	/**
	 * Who is behind this request: [type, short name]. 'human' for people (name '').
	 *
	 * @param string $ua      User agent.
	 * @param array  $headers Lower-case request headers that were checked (accept-language, sec-fetch-*, signature-agent).
	 * @return array
	 */
	public static function classify( $ua, $headers = array() ) {
		$ua = trim( (string) $ua );
		if ( '' === $ua ) {
			return array( 'other_bot', 'No user agent' );
		}
		if ( ! empty( $headers['signature-agent'] ) || isset( $headers['signature-input'] ) ) {
			return array( 'ai_assistant', ! empty( $headers['signature-agent'] ) ? substr( trim( $headers['signature-agent'], '"' ), 0, 40 ) : 'Signed AI agent' );
		}
		foreach ( self::RULES as $rule ) {
			if ( preg_match( $rule[1], $ua, $m ) ) {
				return array( $rule[0], substr( trim( $m[0], ' /\\' ), 0, 40 ) );
			}
		}
		if ( isset( $headers['_request'] ) && preg_match( '/Chrome\/(\d+)|Firefox\/(\d+)/', $ua, $m ) ) {
			$v = (int) ( '' !== $m[1] ? $m[1] : ( $m[2] ?? 0 ) );
			if ( $v >= 90 && '' === trim( (string) ( $headers['accept-language'] ?? '' ) ) && ! isset( $headers['sec-fetch-mode'] ) && ! isset( $headers['sec-fetch-site'] ) ) {
				return array( 'other_bot', 'Disguised browser' );
			}
		}
		if ( ! preg_match( '/Mozilla\/|Opera\//', $ua ) ) {
			$n = preg_replace( '/[\/ ;(].*$/', '', $ua );
			return array( 'other_bot', substr( '' !== $n ? $n : 'Unknown client', 0, 40 ) );
		}
		return array( 'human', '' );
	}

	/**
	 * The type of the current request.
	 *
	 * @return array [type, name]
	 */
	public static function current() {
		$h = array( '_request' => '1' );
		foreach ( array( 'accept-language' => 'HTTP_ACCEPT_LANGUAGE', 'sec-fetch-mode' => 'HTTP_SEC_FETCH_MODE', 'sec-fetch-site' => 'HTTP_SEC_FETCH_SITE', 'signature-agent' => 'HTTP_SIGNATURE_AGENT', 'signature-input' => 'HTTP_SIGNATURE_INPUT' ) as $k => $sv ) {
			if ( isset( $_SERVER[ $sv ] ) ) {
				$h[ $k ] = sanitize_text_field( wp_unslash( $_SERVER[ $sv ] ) );
			}
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return self::classify( $ua, $h );
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'count' ), 99 );
	}

	/**
	 * Which known bot is this user agent? [kind, name] or null.
	 *
	 * @param string $ua User agent.
	 * @return array|null
	 */
	public static function detect( $ua ) {
		if ( '' === $ua ) {
			return null;
		}
		foreach ( self::AI as $k => $name ) {
			if ( false !== stripos( $ua, $k ) ) {
				return array( 'ai', $name );
			}
		}
		foreach ( self::SEARCH as $k => $name ) {
			if ( false !== stripos( $ua, $k ) ) {
				return array( 'search', $name );
			}
		}
		return null;
	}

	/**
	 * Count a page read by a bot (people are counted by the browser counter). Kinds: AI crawlers, AI assistants,
	 * search engines, SEO tools, link previews, uptime tools and other bots and scrapers.
	 */
	public static function count() {
		if ( is_admin() || is_feed() || is_robots() || is_preview() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_user_logged_in() ) {
			return;
		}
		list( $type, $name ) = self::current();
		if ( 'human' === $type ) {
			return;
		}
		$pairs = array( array( 'visitor', $type . '|' . $name ) );
		if ( ! is_404() ) {
			$ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
			$bot = self::detect( $ua );
			if ( $bot && 'ai' === $bot[0] ) {
				list( $otype, $id ) = LGPI_Tracker::current_object();
				$pairs[]             = array( 'aibot', $bot[1] );
				$pairs[]             = array( 'aibotpg', $otype . ':' . (int) $id );
			} elseif ( $bot ) {
				$pairs[] = array( 'srchbot', $bot[1] );
			}
		}
		LGPI_DB::add_dims( $pairs, false );
	}

	/**
	 * People vs bots for a period: people = page views from the counter, bots = pages read (counted on the server).
	 *
	 * @param string $since Y-m-d.
	 * @param string $until Y-m-d.
	 * @return array ['types' => [type => reads], 'bots' => [[type, name, reads]], 'people' => views, 'bot_total' => reads]
	 */
	public static function mix( $since, $until ) {
		$types = array_fill_keys( array_keys( self::TYPES ), 0 );
		$bots  = array();
		foreach ( LGPI_DB::dims( 'visitor', $since, $until, 500 ) as $r ) {
			list( $t, $n ) = array_pad( explode( '|', $r['k'], 2 ), 2, '' );
			if ( ! isset( $types[ $t ] ) || 'human' === $t ) {
				continue;
			}
			$types[ $t ] += (int) $r['views'];
			$bots[]       = array( $t, $n, (int) $r['views'] );
		}
		$people = 0;
		foreach ( LGPI_DB::totals( $since, $until, 'site' ) as $r ) {
			$people += (int) ( $r['views'] ?? 0 );
		}
		$types['human'] = $people;
		return array(
			'types'     => $types,
			'bots'      => $bots,
			'people'    => $people,
			'bot_total' => array_sum( $types ) - $people,
		);
	}

	/**
	 * Counts for a period (for the weekly email and the Pro add-on).
	 *
	 * @param string $since Y-m-d.
	 * @param string $until Y-m-d.
	 * @return array ['ai' => [name => reads], 'search' => [...], 'pages' => [type:id => reads]]
	 */
	public static function summary( $since, $until ) {
		$out = array(
			'ai'     => array(),
			'search' => array(),
			'pages'  => array(),
		);
		foreach ( array(
			'aibot'   => 'ai',
			'srchbot' => 'search',
			'aibotpg' => 'pages',
		) as $dim => $k ) {
			foreach ( LGPI_DB::dims( $dim, $since, $until, 50 ) as $r ) {
				$out[ $k ][ $r['k'] ] = (int) $r['views'];
			}
		}
		return $out;
	}
}
