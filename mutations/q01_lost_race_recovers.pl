my $old = <<'OLD';
            if (!$stored) {
                throw $e;
            }
OLD
chop $old;
my $new = <<'NEW';
            throw $e;
NEW
chop $new;
s/\Q$old\E/$new/ or die "Q01 did not match";
