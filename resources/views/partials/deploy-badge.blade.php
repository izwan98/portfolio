{{-- Put in your footer. Hidden until the deploy script writes storage/app/deploy.json --}}
@inject('deploy', 'App\Support\DeployInfo')
@if ($deploy->exists())
    <button type="button" class="fun-badge" data-fun-badge
            title="Deployed {{ $deploy->at()?->format('j M Y, g:i a') }}">
        <span class="fun-badge__dot" aria-hidden="true"></span>
        <span>
            Live. Last deployed {{ $deploy->ago() }} (<code>{{ $deploy->sha() }}</code>)@if ($deploy->onFriday())<span class="fun-badge__friday">, on a Friday. Brave.</span>@endif
        </span>
    </button>
@endif
