import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
  const { name } = usePage().props;

  return (
    <>
      <div className="flex shrink-0 items-center justify-center">
        <AppLogoIcon className="w-10 sm:w-12 md:w-14 group-data-[collapsible=icon]:w-8" />
      </div>
      <div className="ml-2 grid flex-1 text-left text-sm group-data-[collapsible=icon]:hidden">
        <span className="mb-0.5 truncate leading-tight font-semibold">
          Foodsphere Asia Corp.
        </span>
      </div>
    </>
  );
}