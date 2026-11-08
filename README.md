# Post feed for XenForo 2.3

An RSS feed with one item per post, newest first, carrying the whole post.
XenForo's own feeds have one item per thread and show only a cut-down first post,
so replies never reach a feed reader.

- `/whats-new/posts/index.rss` covers every forum that shows in What's new.
- `/whats-new/posts/index.rss?forum=<node id>` covers one forum.

The feed shows only what the reader can see, which for a feed reader means what a
guest can see. A forum a guest cannot open returns 404. Every page links the main
feed in its `<head>`, and each forum page also links its own, so a feed reader
finds both from the page URL.

The finished feed is cached for five minutes per forum and permission set, in
whatever cache `config.php` sets up. With no cache configured every request
builds it.

## Install

The add-on ID is `TD/PostFeed`. Copy `upload/` over the XenForo root, then run
`php cmd.php xf-addon:install TD/PostFeed`, or install from the ACP.

To build the zip the ACP installer takes:

```
zip -r td-postfeed-$(jq -r .version_string upload/src/addons/TD/PostFeed/addon.json).zip upload
```

## Releasing

Raise `version_id` and `version_string` in `addon.json`, commit, and tag
`v<version_string>`. XenForo only runs an upgrade when `version_id` goes up.
