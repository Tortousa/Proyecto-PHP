# Introduction

REST API of Segunda Marcha, a car rental company with several branches: fleet catalogue, branches, extras, insurances and favourites.

<aside>
    <strong>Base URL</strong>: <code>http://127.0.0.1:8000</code>
</aside>

    Public endpoints (catalogue, branches, extras, insurances) need no token. Endpoints marked **requires authentication** need a Sanctum token: get one with `POST /api/auth/register` or `POST /api/auth/login` and send it as `Authorization: Bearer <token>`.

    Every response uses the format `{ "data": ..., "meta": ... }`; paginated lists add `links`.

    <aside>As you scroll, you'll see code examples for working with the API in different programming languages in the dark area to the right (or as part of the content on mobile).
    You can switch the language used with the tabs at the top right (or from the nav menu at the top left on mobile).</aside>

