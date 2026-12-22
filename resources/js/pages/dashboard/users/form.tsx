import PasswordInput from '@/components/password-input';
import { Label } from '@/components/ui/label';
import InputError from '@/components/input-error';
import { Editor, layout, users } from '@/components/management';
import type { Member } from '@/components/management';
import { Input } from '@/components/ui/input';
export default function UserForm({ user }: { user: Member | null }) {
    return (
        <Editor section={users} record={user}>
            {(errors) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="email">Email</Label>
                        <Input
                            type="email"
                            id="email"
                            name="email"
                            required
                            maxLength={255}
                            defaultValue={user?.email}
                        />
                        <InputError message={errors.email} />
                    </div>
                    <p className="text-sm text-muted-foreground">
                        New and changed addresses require verification.
                    </p>
                    {!user && (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="new-password"
                                    required
                                />
                                <InputError message={errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirm password
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                />
                            </div>
                        </>
                    )}
                </>
            )}
        </Editor>
    );
}
UserForm.layout = layout(users);
