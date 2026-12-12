<?php
namespace TikScraper\Items;

use TikScraper\Cache;
use TikScraper\Constants\CachingMode;
use TikScraper\Models\Feed;
use TikScraper\Models\Info;
use TikScraper\Sender;

/**
 * Top-level comments of a video (/comment/list/), PER_PAGE per page.
 * Feed items are TikTok's comment objects as sent (snake_case); Feed::$total is the
 * video's comment count. Replies to a comment are in Replies.
 */
class Comments extends Base {
    public const PER_PAGE = 20;

    protected CachingMode $caching_mode = CachingMode::FEED_ONLY;

    private string $videoId;

    function __construct(string $videoId, Sender $sender, Cache $cache) {
        parent::__construct($videoId, 'comments', $sender, $cache);
        $this->videoId = $videoId;
        if (!isset($this->info)) {
            $this->info();
        }
    }

    public function info(): self {
        // Comments have no info, fill with some predefined data
        $this->info = Info::fromObj((object) [
            "detail" => (object) []
        ]);
        return $this;
    }

    /**
     * @param int $cursor Offset: 0, PER_PAGE, 2 * PER_PAGE...
     */
    public function feed(int $cursor = 0): self {
        $this->cursor = $cursor;
        if (!$this->handleFeedCache()) {
            $req = $this->sender->sendApi('/comment/list/', [
                'aweme_id' => $this->videoId,
                'count' => self::PER_PAGE,
                'cursor' => $cursor
            ], '/video/' . $this->videoId);
            $this->feed = Feed::fromReq($req);
        }
        return $this;
    }
}
