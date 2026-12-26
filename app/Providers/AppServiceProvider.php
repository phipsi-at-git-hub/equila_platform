<?php

namespace App\Providers;

use App\Models\Community\Community;
use App\Models\Community\CommunityGroup;
use App\Models\Community\CommunityGroupMember;
use App\Models\Community\CommunityMember;
use App\Models\Community\CommunityPost;
use App\Models\Community\CommunityPostComment;
use App\Models\Contact\Address;
use App\Models\Contact\Email;
use App\Models\Contact\PhoneNumber;
use App\Models\EntityStructures\PersonRole;
use App\Models\EntityStructures\Role;
use App\Models\EntityStructures\UserRole;
use App\Models\Horse\Horse;
use App\Models\Identity\User;
use App\Models\Identity\UserSetting;
use App\Models\People\Person;
use App\Models\People\PersonAddress;
use App\Models\People\PersonEmail;
use App\Models\People\PersonPhoneNumber;
use App\Models\RidingAccount\RidingAccount;
use App\Models\RidingAccount\RidingAccountCreditLot;
use App\Models\RidingAccount\RidingAccountCreditType;
use App\Models\RidingAccount\RidingAccountOrganizer;
use App\Models\RidingAccount\RidingAccountParticipant;
use App\Models\Settings\SystemSetting;
use App\Observers\Metadata\CreatedByObserver;
use App\Observers\Metadata\UpdatedByObserver;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * AppServiceProvider
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'user' => User::class,
            'horse' => Horse::class, 
            'community' => Community::class,
            'person' => Person::class,
        ]);

        $modelsWithCreatedBy = [
            User::class, 
            UserSetting::class, 

            Person::class, 
            PersonAddress::class, 
            PersonEmail::class, 
            PersonPhoneNumber::class, 

            Address::class, 
            Email::class, 
            PhoneNumber::class, 

            Role::class, 
            UserRole::class, 
            PersonRole::class,

            Community::class, 
            CommunityMember::class, 
            CommunityGroup::class, 
            CommunityGroupMember::class, 
            CommunityPost::class, 
            CommunityPostComment::class, 

            RidingAccount::class, 
            RidingAccountCreditLot::class, 
            RidingAccountCreditType::class, 
            RidingAccountOrganizer::class, 
            RidingAccountParticipant::class, 
        ]; 

        $modelsWithUpdatedBy = [
            ...$modelsWithCreatedBy, 
            SystemSetting::class, 
        ]; 

        foreach ($modelsWithCreatedBy as $model) {
            $model::observe(CreatedByObserver::class); 
        }

        foreach ($modelsWithUpdatedBy as $model) {
            $model::observe(UpdatedByObserver::class); 
        }
    }
}
