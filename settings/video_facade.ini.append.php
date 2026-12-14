<?php /* #?ini charset="utf-8"?

# exp_video_facade: click-to-load video facade for YouTube and Vimeo.
# Override any of these in settings/override/video_facade.ini.append.php or per siteaccess.

[FacadeSettings]
# Providers this site accepts. A URL of any other provider renders nothing (and a debug warning).
Providers[]
Providers[]=youtube
Providers[]=vimeo

# facade: poster + play button, the player loads on click (the point of this extension).
# iframe: the provider's player loads with the page, as a plain embed does. Useful to compare page
#         weight, or for a page where the video must be ready at once. The custom tag attribute
#         "mode" and the operator option 'mode' override this per video.
DefaultMode=facade

# Host of the YouTube player: www.youtube-nocookie.com (privacy-enhanced mode, no cookies until play)
# or www.youtube.com. Nothing else is accepted.
YouTubeEmbedHost=www.youtube-nocookie.com

# Vimeo's "do not track" player parameter (dnt=1): no cookies, no session tracking.
VimeoDoNotTrack=enabled

# Start playing right away once the visitor pressed play (one click, not two).
Autoplay=enabled

# The line under the video saying where the video loads from once played.
ShowProviderNotice=enabled

# Open a connection to the player's host when the pointer moves over the play button, to start
# playback a little faster. Off by default: it contacts the provider before the visitor chose to play.
PreconnectOnHover=disabled

[ThumbnailSettings]
# Where the posters are kept, below the storage directory (var/<site>/storage/). Keep it under images/:
# that is the storage folder the web server serves as files in a standard setup.
StorageSubdirectory=images/_video-facade

# YouTube poster size: default (120x90), mqdefault (320x180), hqdefault (480x360), sddefault (640x480),
# maxresdefault (1280x720, HD uploads only). When the size is missing, hqdefault is tried next.
YouTubeThumbnailSize=hqdefault

# Width asked from Vimeo's oEmbed for its poster (200 to 1920).
VimeoThumbnailWidth=640

# Ask the provider's oEmbed endpoint for the video's title, used for the accessible label and the caption
# when the editor gave none. The answer is stored next to the poster; asked once per video.
FetchTitles=enabled

# Seconds before a failed lookup (deleted or private video, network trouble) is tried again.
RetryAfter=3600

# Seconds to connect, and for the whole fetch.
ConnectTimeout=2
Timeout=4

# Seconds of fetching one page render may spend in all. Past it the remaining new videos show the
# placeholder for this render only, and get their poster on the next one.
RequestBudget=5

# Largest poster accepted, in bytes.
MaxBytes=1048576

# Image hosts posters may come from (HTTPS only, no redirects followed).
AllowedImageHosts[]
AllowedImageHosts[]=i.ytimg.com
AllowedImageHosts[]=img.youtube.com
AllowedImageHosts[]=i.vimeocdn.com

# Make the server's lookups over IPv4 only (for hosts whose IPv6 route is broken).
ForceIPv4=disabled

UserAgent=Exponential video facade

*/ ?>
