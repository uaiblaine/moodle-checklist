my $old = <<'OLD';
                self::anonymise_teacher($isql, '= :userid', $params);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y18 did not match";
