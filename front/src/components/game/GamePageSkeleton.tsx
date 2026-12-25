// Squelette affiché pendant le chargement de la fiche : zones grises à la place du contenu
function Block({ className }: { className: string }) {
  return (
    <div className={`animate-pulse rounded-md bg-fond-eleve ${className}`} />
  );
}

function GamePageSkeleton() {
  return (
    <div aria-busy="true">
      <p role="status" className="sr-only">
        Chargement de la fiche…
      </p>
      <div
        aria-hidden="true"
        className="hero-backdrop h-[220px] lg:h-[340px]"
      />
      <div className="relative mx-auto -mt-[120px] max-w-[1280px] px-4 pb-10 lg:-mt-[220px] lg:px-10 lg:pb-16">
        <div className="flex flex-col items-center gap-3 lg:flex-row lg:items-end lg:gap-10">
          <Block className="h-[202px] w-[152px] rounded-xl lg:h-[322px] lg:w-[242px] lg:rounded-[14px]" />
          <div className="flex w-full flex-col items-center gap-3 lg:items-start lg:gap-3.5">
            <Block className="h-6 w-40" />
            <Block className="h-10 w-3/4 max-w-120 lg:h-14" />
            <Block className="h-5 w-56" />
          </div>
        </div>
        <div className="mt-7 space-y-3 lg:mt-12">
          <Block className="h-7 w-36" />
          <Block className="h-4 w-full max-w-[680px]" />
          <Block className="h-4 w-full max-w-[680px]" />
          <Block className="h-4 w-2/3 max-w-120" />
        </div>
        <Block className="mt-10 h-48 w-full max-w-210 rounded-[14px]" />
      </div>
    </div>
  );
}

export default GamePageSkeleton;
