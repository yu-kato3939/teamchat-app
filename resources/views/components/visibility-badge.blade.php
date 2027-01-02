@props(['channel'])

<span class="badge {{ $channel->isPublic() ? 'badge--public' : 'badge--private' }}">{{ $channel->isPublic() ? '公開' : 'プライベート' }}</span>
