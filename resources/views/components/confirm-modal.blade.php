@props(['id', 'title', 'confirm' => 'Konfirmasi', 'cancel' => 'Batal'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-message"
    class="m-auto w-100 max-w-[92vw] rounded-2xl p-6 shadow-xl backdrop:bg-slate-950/40">
    <h2 id="{{ $id }}-title" class="text-lg font-semibold">{{ $title }}</h2>
    <div id="{{ $id }}-message" class="mt-2 text-sm leading-6 text-slate-600">{{ $slot }}</div>
    <form method="dialog" class="mt-6 flex flex-wrap justify-end gap-2">
        <button value="cancel" autofocus class="ohs-btn">{{ $cancel }}</button>
        <button value="confirm" class="ohs-btn bg-red-600! text-white! hover:bg-red-700!">{{ $confirm }}</button>
    </form>
</dialog>
