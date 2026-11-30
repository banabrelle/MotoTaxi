@extends('layouts.app')
@section('title', 'Accueil')

@section('content')
<section class="hero p-4 p-md-5 mb-4">
    <div class="row align-items-center">
        <div class="col-lg-7">
            <h1 class="display-5 fw-bold">Votre moto-taxi, <span class="accent">en quelques clics</span></h1>
            <p class="lead mb-4">Trouvez un conducteur disponible près de vous à Ngaoundéré, réservez et suivez votre course en temps réel.</p>
            <a href="{{ route('register') }}" class="btn btn-warning btn-lg me-2 mb-2">Créer un compte</a>
            <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg mb-2">Se connecter</a>
        </div>
        <div class="col-lg-5 d-none d-lg-block text-center" style="font-size:7rem;">🏍️</div>
    </div>
</section>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <span class="feature-icon mb-3"><i class="bi bi-geo-alt"></i></span>
            <h5>Conducteurs proches</h5>
            <p class="text-muted mb-0">Seuls les conducteurs réellement libres et récemment localisés sont proposés.</p>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <span class="feature-icon mb-3"><i class="bi bi-shield-check"></i></span>
            <h5>Réservation sûre</h5>
            <p class="text-muted mb-0">Un conducteur ne peut être réservé que par un seul client à la fois.</p>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <span class="feature-icon mb-3"><i class="bi bi-star"></i></span>
            <h5>Évaluations</h5>
            <p class="text-muted mb-0">Notez chaque course terminée pour aider la communauté à choisir.</p>
        </div></div>
    </div>
</div>
@endsection
