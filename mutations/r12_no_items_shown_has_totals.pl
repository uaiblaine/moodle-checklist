my $old = <<'OLD';
                $ugrade->checked = 0;
                $ugrade->total = 0;

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "R12 did not match";
