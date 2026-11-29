import type { PageProps } from '@inertiajs/core';

import type { AuthProps } from '@Shared/Auth/Types/auth.types';
import type { LocalizationProps } from '@Shared/Localization/Types/localization.types';

export interface SharedPageProps extends PageProps {
    auth: AuthProps;
    localization: LocalizationProps;
}
