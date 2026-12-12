<?php
namespace TikScraper\Items;

use TikScraper\Cache;
use TikScraper\Constants\CachingMode;
use TikScraper\Models\Feed;
use TikScraper\Models\Info;
use TikScraper\Sender;

/**
 * Replies to one comment of a video (/comment/list/reply/), PER_PAGE per page.
 * Feed items are TikTok's comment objects as sent (snake_case).
 */
class Replies extends Base {
    public const PER_PAGE = 50;

    protected CachingMode $caching_mode = CachingMode::FEED_ONLY;

    private string $videoId;
    private string $commentId;

    function __construct(string $videoId, string $commentId, Sender $sender, Cache $cache) {
        // A comment ID is unique on its own, so it is the cache term
        parent::__construct($commentId, 'replies', $sender, $cache);
        $this->videoId = $videoId;
        $this->commentId = $commentId;
        if (!isset($this->info)) {
            $this->info();
        }
    }

    public function info(): self {
        // Replies have no info, fill with some predefined data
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
            $req = $this->sender->sendApi('/comment/list/reply/', [
                'item_id' => $this->videoId,
                'comment_id' => $this->commentId,
                'count' => self::PER_PAGE,
                'cursor' => $cursor
            ], '/video/' . $this->videoId);
            $this->feed = Feed::fromReq($req);
        }
        return $this;
    }
}
