<x-layout title="E-mail overený" description="E-mailová adresa bola úspešne overená.">
    <div class="flex-1 min-h-full w-full py-12 md:py-20 flex items-center justify-center px-4 bg-neutral-950">
        <div class="w-full max-w-lg">
            <div class="bg-neutral-900 rounded-lg border border-neutral-800 shadow-sm p-8 sm:p-10 space-y-6 text-center">
                <div class="space-y-2">
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">E-mail bol úspešne overený</h1>
                    <p class="text-sm sm:text-base text-neutral-300 leading-relaxed">
                        Účet teraz čaká na schválenie manažérom kina. Hneď ako ho schváli, príde ti e-mail a&nbsp;môžeš sa prihlásiť.
                    </p>
                </div>

                <div class="pt-2">
                    <a
                        href="{{ route('login') }}"
                        class="w-full py-3.5 px-5 bg-neutral-100 hover:bg-white text-neutral-900 font-bold rounded-xl text-sm transition shadow-lg shadow-black/40 flex items-center justify-center gap-2 group"
                    >
                        <span>Prejsť na prihlásenie</span>
                        <i class="fa-solid fa-arrow-right text-xs text-neutral-900 group-hover:translate-x-1 transition-transform"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-layout>
