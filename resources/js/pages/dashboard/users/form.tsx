import InputError from '@/components/input-error';
import { Editor, layout, users } from '@/components/management';
import type { Member } from '@/components/management';
import { Input } from '@/components/ui/input';
export default function UserForm({ user }: { user: Member | null }) {
    return (
        <Editor section={users} record={user}>
            {(errors) => (
                <>
                    <label>
                        Email
                        <Input
                            type="email"
                            name="email"
                            required
                            maxLength={255}
                            defaultValue={user?.email}
                        />
                        <InputError message={errors.email} />
                    </label>
                    <p className="text-sm text-muted-foreground">
                        New and changed addresses require verification.
                    </p>
                    {!user && (
                        <>
                            <label>
                                Password
                                <Input
                                    type="password"
                                    name="password"
                                    autoComplete="new-password"
                                    required
                                />
                                <InputError message={errors.password} />
                            </label>
                            <label>
                                Confirm password
                                <Input
                                    type="password"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                />
                            </label>
                        </>
                    )}
                </>
            )}
        </Editor>
    );
}
UserForm.layout = layout(users);
