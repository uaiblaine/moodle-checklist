my $old = <<'OLD';
                    'u.id' . $namesql->selects,

OLD
chop $old;
my $new = <<'NEW';
                    'u.id, u.firstname, u.lastname',

NEW
chop $new;
s/\Q$old\E/$new/ or die "R13 did not match";
