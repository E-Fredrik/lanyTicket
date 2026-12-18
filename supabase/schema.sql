-- Run once in the Supabase SQL editor. Safe to run again.

create table if not exists public.bookings (
    id bigint generated always as identity primary key,
    user_id uuid not null references auth.users (id) on delete cascade,
    ticket_type text not null check (ticket_type in ('standard', 'premium')),
    quantity smallint not null check (quantity between 1 and 4),
    full_name text not null check (char_length(full_name) <= 255),
    email text not null,
    updates boolean not null default false,
    created_at timestamptz not null default now()
);

create index if not exists bookings_user_id_created_at_idx on public.bookings (user_id, created_at desc);

alter table public.bookings enable row level security;

revoke all on public.bookings from anon, authenticated;
grant select on public.bookings to authenticated;
grant select, insert, update, delete on public.bookings to service_role;

-- Users see only their own bookings. Realtime applies the same policy.
drop policy if exists "read own bookings after 2fa" on public.bookings;
drop policy if exists "read own bookings" on public.bookings;
create policy "read own bookings" on public.bookings
    for select to authenticated
    using (user_id = (select auth.uid()));

-- Left over from the removed 2FA step. Safe to drop; holds only session ids.
drop table if exists public.verified_sessions;

do $$
begin
    if not exists (
        select 1 from pg_publication_tables
        where pubname = 'supabase_realtime' and schemaname = 'public' and tablename = 'bookings'
    ) then
        alter publication supabase_realtime add table public.bookings;
    end if;
end $$;
