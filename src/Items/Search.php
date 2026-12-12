<?php
namespace TikScraper\Items;

use TikScraper\Cache;
use TikScraper\Constants\CachingMode;
use TikScraper\Models\Feed;
use TikScraper\Models\Info;
use TikScraper\Sender;

/**
 * Video search by keyword: /search/item/full/, the endpoint behind TikTok's /search page
 * and its SEO /discover/<word> landings. Only videos, with the standard itemStruct.
 * Anonymous search serves one reliable batch; later pages need a logged-in session.
 */
class Search extends Base {
    // Fixed web_search_code that TikTok's web frontend sends on /search
    private const WEB_SEARCH_CODE = '{"tiktok":{"client_params_x":{"search_engine":{"ies_mt_user_live_video_card_use_libra":1,"mt_search_general_user_live_card":1}},"search_server":{}}}';
    public const PER_PAGE = 20;

    protected CachingMode $caching_mode = CachingMode::FEED_ONLY;

    private string $keyword;

    function __construct(string $keyword, Sender $sender, Cache $cache) {
        // The cache key uses a digest: a keyword is free text of any length,
        // and JSON cache engines use the key as a file name
        parent::__construct(sha1($keyword), 'search', $sender, $cache);
        $this->keyword = $keyword;
        if (!isset($this->info)) {
            $this->info();
        }
    }

    public function info(): self {
        // A search has no info, fill with some predefined data
        $this->info = Info::fromObj((object) [
            "detail" => (object) []
        ]);
        return $this;
    }

    public function feed(int $cursor = 0): self {
        $this->cursor = $cursor;
        if (!$this->handleFeedCache()) {
            $req = $this->sender->sendApi('/search/item/full/', [
                'keyword' => $this->keyword,
                'cursor' => $cursor,
                'count' => self::PER_PAGE,
                'from_page' => 'search',
                'web_search_code' => self::WEB_SEARCH_CODE
            ], '/search');
            $this->feed = Feed::fromReq($req);
        }
        return $this;
    }

    /**
     * An empty result list is often a soft block, so it does not count as a success
     * and is not cached
     */
    public function feedOk(): bool {
        return parent::feedOk() && count($this->feed->items) > 0;
    }
}
